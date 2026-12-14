<?php

use App\Models\User;
use Illuminate\Support\Facades\Gate;

test('appearance defaults to sentence case', function () {
    Gate::define('configuration.manage', fn (User $user) => true);

    $this->actingAs(User::factory()->create())
        ->get(route('configurations.appearance.edit'))
        ->assertOk()
        ->assertSeeHtml('data-display-case="sentence"')
        ->assertSeeText('Interface capitalization')
        ->assertSeeText('Sentence case (User management)')
        ->assertSeeText('Title case (User Management)')
        ->assertSeeText('Lowercase (user management)')
        ->assertSeeText('Uppercase (USER MANAGEMENT)');

    $this->assertDatabaseHas('app_settings', ['setting_key' => 'ui_label_case', 'setting_value' => 'sentence']);
});

test('a manager can select title case for dashboard displays without changing stored values', function () {
    Gate::define('configuration.manage', fn (User $user) => true);
    Gate::define('users.view', fn (User $user) => true);
    $manager = User::factory()->create();
    $member = User::factory()->create(['name' => 'Alex de Souza', 'job_title' => 'real estate SME']);

    $this->actingAs($manager)
        ->patch(route('configurations.appearance.update'), ['label_case' => 'title'])
        ->assertRedirect(route('configurations.appearance.edit'));

    $this->assertDatabaseHas('app_settings', ['setting_key' => 'ui_label_case', 'setting_value' => 'title']);

    $this->actingAs($member)
        ->get(route('users.index'))
        ->assertOk()
        ->assertSeeHtml('data-display-case="title"')
        ->assertSee('assets-dashboard/js/display-case.js')
        ->assertSeeHtml('<h1>User Management</h1>')
        ->assertSeeHtml('<p>User Management</p>')
        ->assertSeeText('Sync PHRIS Users')
        ->assertSeeText('Sync from PHRIS')
        ->assertSeeText('real estate SME');

    $this->get(route('users.show', $member))
        ->assertOk()
        ->assertSeeHtml('aria-current="page">Alex de Souza</span>')
        ->assertSeeHtml('>User Management</a>')
        ->assertSeeText('Back to Users');

    $this->assertDatabaseHas('users', ['id' => $member->id, 'name' => 'Alex de Souza', 'job_title' => 'real estate SME']);

    $this->actingAs($manager)
        ->patch(route('configurations.appearance.update'), ['label_case' => 'sentence'])
        ->assertRedirect(route('configurations.appearance.edit'));

    $this->get(route('users.index'))
        ->assertOk()
        ->assertSeeHtml('<h1>User management</h1>')
        ->assertSeeText('Sync PHRIS users');
});

test('appearance rejects unsupported modes', function () {
    Gate::define('configuration.manage', fn (User $user) => true);

    $this->actingAs(User::factory()->create())
        ->patch(route('configurations.appearance.update'), ['label_case' => 'alternating'])
        ->assertSessionHasErrors('label_case');

    $this->assertDatabaseHas('app_settings', ['setting_key' => 'ui_label_case', 'setting_value' => 'sentence']);
});

test('lowercase and uppercase are passed to dashboard displays without rewriting records', function (string $mode, string $heading, string $sync, string $back) {
    Gate::define('configuration.manage', fn (User $user) => true);
    Gate::define('users.view', fn (User $user) => true);
    $manager = User::factory()->create();
    $member = User::factory()->create(['name' => 'Alex de Souza', 'job_title' => 'real estate SME']);

    $this->actingAs($manager)
        ->patch(route('configurations.appearance.update'), ['label_case' => $mode])
        ->assertRedirect(route('configurations.appearance.edit'));

    $this->assertDatabaseHas('app_settings', ['setting_key' => 'ui_label_case', 'setting_value' => $mode]);

    $this->actingAs($member)
        ->get(route('users.index'))
        ->assertOk()
        ->assertSeeHtml("data-display-case=\"{$mode}\"")
        ->assertSeeHtml("<h1>{$heading}</h1>")
        ->assertSeeHtml("<p>{$heading}</p>")
        ->assertSeeText($sync)
        ->assertSeeText('real estate SME');

    $this->get(route('users.show', $member))
        ->assertOk()
        ->assertSeeHtml('aria-current="page">Alex de Souza</span>')
        ->assertSeeHtml(">{$heading}</a>")
        ->assertSeeText($back);
})->with([
    'lowercase' => ['lowercase', 'user management', 'sync phris users', 'back to users'],
    'uppercase' => ['uppercase', 'USER MANAGEMENT', 'SYNC PHRIS USERS', 'BACK TO USERS'],
]);

test('only users with configuration management access can view or change appearance', function () {
    config(['app.authorization_enabled' => true]);
    Gate::before(fn (User $user, string $ability) => $ability === 'configuration.manage' ? false : null);

    $this->actingAs(User::factory()->create());
    $this->get(route('configurations.appearance.edit'))->assertForbidden();
    $this->patch(route('configurations.appearance.update'), ['label_case' => 'title'])->assertForbidden();

    $this->assertDatabaseHas('app_settings', ['setting_key' => 'ui_label_case', 'setting_value' => 'sentence']);
});
