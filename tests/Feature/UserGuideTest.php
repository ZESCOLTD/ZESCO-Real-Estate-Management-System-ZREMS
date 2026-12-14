<?php

use App\Livewire\UserGuide\Index;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

test('guests are redirected from the user guide', function () {
    $this->get(route('user-guide.index'))->assertRedirect(route('login'));
});

test('the guide limits articles and walkthroughs to the permissions granted to the signed-in role', function () {
    $role = Role::create(['name' => 'Asset Reader', 'guard_name' => 'web']);
    $role->givePermissionTo(Permission::create(['name' => 'asset_register.view', 'guard_name' => 'web']));
    $this->actingAs(User::factory()->create()->assignRole($role));

    $this->get(route('user-guide.index'))
        ->assertOk()
        ->assertSeeLivewire(Index::class)
        ->assertSee('aria-current="page">User guide</span>', false)
        ->assertSeeText('Find your way around ZREMS')
        ->assertSeeText('Search for an asset')
        ->assertSeeText('Locate an asset')
        ->assertDontSeeText('Import assets from Excel')
        ->assertDontSeeText('Explore role permissions')
        ->assertDontSeeText('Review applications awaiting verification');

    $this->get(route('user-guide.index', ['q' => 'asset number', 'topic' => 'assets']))
        ->assertOk()
        ->assertSeeText('1 article')
        ->assertSeeText('Search for an asset')
        ->assertDontSeeText('Manage notifications');

    $this->get(route('user-guide.index', ['q' => 'awaiting verification']))
        ->assertOk()
        ->assertSeeText('No articles found');

    Livewire::test(Index::class)->set('topic', 'assets')->set('query', 'asset number')
        ->assertSeeText('1 article')->call('clearFilters')
        ->assertSet('query', '')->assertSet('topic', '');
});

test('walkthroughs link to live pages and render only on the matching step route', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('dashboard', ['guide' => 'getting-started', 'guide_step' => 1]))
        ->assertOk()
        ->assertSee('data-guide-target="[data-widget=&quot;pushmenu&quot;]"', false)
        ->assertSee('id="guide-spotlight"', false)
        ->assertSee('marker-end="url(#guide-arrowhead)"', false)
        ->assertSee(route('settings.notifications', ['guide' => 'getting-started', 'guide_step' => 2]))
        ->assertSeeText('Next step');

    $this->get(route('settings.notifications', ['guide' => 'getting-started', 'guide_step' => 2]))
        ->assertOk()
        ->assertSeeText('Find notification settings')
        ->assertSeeText('Finish');

    $this->get(route('settings.notifications', ['guide' => 'getting-started', 'guide_step' => 1]))
        ->assertOk()
        ->assertDontSee('id="guide-walkthrough"', false);
});

test('direct walkthrough URLs still respect role permissions', function () {
    $this->actingAs(User::factory()->create());
    $this->get(route('configurations.roles.index', ['guide' => 'administration', 'guide_step' => 1]))
        ->assertOk()
        ->assertDontSee('id="guide-walkthrough"', false);

    Gate::define('configuration.manage', fn (User $user) => true);
    $this->get(route('configurations.roles.index', ['guide' => 'administration', 'guide_step' => 1]))
        ->assertOk()
        ->assertSee('data-guide-target="#roles-register-title"', false);
});

test('all guide articles and tours have valid destinations', function () {
    Gate::before(fn (User $user) => true);
    $this->actingAs(User::factory()->create())
        ->get(route('user-guide.index'))
        ->assertOk()
        ->assertSeeText('Find a lease agreement')
        ->assertSeeText('Find a user account')
        ->assertSeeText('Explore role permissions');

    foreach (config('user-guide') as $topic) {
        foreach ($topic['walkthrough']['steps'] ?? [] as $step) {
            expect(route($step['route']))->not->toBeEmpty();
        }
    }
});
