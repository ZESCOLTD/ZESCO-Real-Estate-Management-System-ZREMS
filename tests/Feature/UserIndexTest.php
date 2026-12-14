<?php

use App\Livewire\Users\UserEdit;
use App\Livewire\Users\UserIndex;
use App\Livewire\Users\UserShow;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

test('the users page shows the shared breadcrumb header and its actions', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('users.index'))
        ->assertOk()
        ->assertSee('--app-brand-primary: '.config('theme.color_primary').';')
        ->assertSee('--app-brand-accent: '.config('theme.color_accent').';')
        ->assertSee('aria-label="Breadcrumb"', false)
        ->assertSee('href="'.route('dashboard').'">Dashboard</a>', false)
        ->assertSee('aria-current="page">User management</span>', false)
        ->assertSee('<h1>User management</h1>', false)
        ->assertSee('wire:click="startFullSync"', false)
        ->assertSee('data-target="#userModal"', false)
        ->assertSee('assets-dashboard/css/app-register.css')
        ->assertSeeText($user->name);
});

test('the users page marks User Management as current in the shared sidebar', function () {
    Gate::define('users.view', fn (User $user) => true);

    $response = $this->actingAs(User::factory()->create())->get(route('users.index'));

    $response->assertOk()
        ->assertSee('assets-dashboard/css/app-sidebar.css')
        ->assertSee('aria-label="Main navigation"', false)
        ->assertSee('data-widget="treeview"', false)
        ->assertSee('data-widget="pushmenu"', false);

    $this->assertMatchesRegularExpression(
        '/href="'.preg_quote(route('users.index'), '/').'"\s+class="nav-link active"\s+aria-current="page"/',
        $response->getContent(),
    );
});

test('the users register still filters by search and status', function () {
    User::factory()->create(['name' => 'Active Example', 'is_banned' => false]);
    User::factory()->create(['name' => 'Banned Example', 'is_banned' => true]);

    Livewire::test(UserIndex::class)
        ->set('statusFilter', 'inactive')
        ->assertSeeText('Banned Example')
        ->assertDontSeeText('Active Example')
        ->set('search', 'No matching account')
        ->assertSeeText('No users found for the current filters.');
});

test('the user detail page shows the shared header, account summary and detail tabs', function () {
    $user = User::factory()->create(['name' => 'Example User', 'is_banned' => true, 'job_title' => 'Asset Reviewer']);
    $user->assignRole(Role::create(['name' => 'Asset Officer', 'guard_name' => 'web']));

    $this->actingAs($user)
        ->get(route('users.show', $user))
        ->assertOk()
        ->assertSee('href="'.route('users.index').'">User management</a>', false)
        ->assertSee('aria-current="page">Example User</span>', false)
        ->assertSee(route('users.edit', $user))
        ->assertSee('assets-dashboard/css/user-details.css')
        ->assertSee('app-register__status--banned')
        ->assertSeeText('Asset Officer')
        ->assertSee('aria-controls="user-work"', false)
        ->assertSee('aria-labelledby="user-tab-activity"', false)
        ->assertSeeText('Asset Reviewer');
});

test('the user editor shows profile breadcrumbs and saves editable information', function () {
    $user = User::factory()->create(['name' => 'Example User']);
    $this->actingAs($user)
        ->get(route('users.edit', $user))
        ->assertOk()
        ->assertSee('aria-current="page">Edit user</span>', false)
        ->assertSee('href="'.route('users.show', $user).'">Example User</a>', false)
        ->assertSeeText('Personal information')
        ->assertSeeText('Work information')
        ->assertSeeText('Account settings')
        ->assertSeeText('Save changes');

    Livewire::test(UserEdit::class, ['user' => $user])
        ->set('email', 'not-an-email')
        ->call('update')
        ->assertHasErrors(['email' => 'email'])
        ->assertSeeHtml('id="edit-user-error-email"')
        ->set('email', $user->email)
        ->set('job_title', 'Asset Reviewer')
        ->set('section', 'Asset Management')
        ->call('update')
        ->assertRedirect(route('users.index'));

    $this->assertModelExists($user);
    expect($user->fresh()->job_title)->toBe('Asset Reviewer')
        ->and($user->fresh()->functional_section)->toBe('Asset Management');
});

test('authorized profile managers can add a role without replacing existing roles', function () {
    $actor = User::factory()->create();
    $actor->givePermissionTo(
        Permission::findOrCreate('users.update', 'web'),
        Permission::findOrCreate('configuration.manage', 'web'),
    );
    $user = User::factory()->create()->assignRole(Role::findOrCreate('Asset Officer', 'web'));
    $newRole = Role::findOrCreate('Tenant Officer', 'web');
    $protectedRole = Role::findOrCreate('Super Administrator', 'web');
    $restrictedRole = Role::findOrCreate('Workflow Operator', 'web');
    $restrictedRole->givePermissionTo(Permission::findOrCreate('workflow.manage', 'web'));

    Livewire::actingAs($actor)->test(UserShow::class, ['user' => $user])
        ->assertSeeText('Assign role')
        ->assertDontSeeText('Super Administrator')
        ->assertDontSeeText('Workflow Operator')
        ->set('roleToAssign', $protectedRole->id)
        ->call('assignRole')
        ->assertHasErrors(['roleToAssign' => 'in'])
        ->set('roleToAssign', $restrictedRole->id)
        ->call('assignRole')
        ->assertHasErrors(['roleToAssign' => 'in'])
        ->set('roleToAssign', $newRole->id)
        ->call('assignRole')
        ->assertHasNoErrors()
        ->assertSeeText('Role assigned successfully.');

    expect($user->fresh()->getRoleNames()->sort()->values()->all())->toBe(['Asset Officer', 'Tenant Officer']);

    Livewire::test(UserEdit::class, ['user' => $user->fresh()])
        ->set('name', 'Updated User')
        ->call('update')
        ->assertHasNoErrors();

    expect($user->fresh()->getRoleNames()->sort()->values()->all())->toBe(['Asset Officer', 'Tenant Officer']);
});

test('profile role assignment rejects users without both permissions and self assignments', function () {
    $actor = User::factory()->create();
    $permission = Permission::findOrCreate('users.update', 'web');
    $actor->givePermissionTo($permission);
    $role = Role::findOrCreate('Asset Officer', 'web');

    Livewire::actingAs($actor)->test(UserShow::class, ['user' => User::factory()->create()])
        ->assertDontSeeText('Assign role')
        ->set('roleToAssign', $role->id)
        ->call('assignRole')
        ->assertForbidden();

    $actor->givePermissionTo(Permission::findOrCreate('configuration.manage', 'web'));
    Livewire::actingAs($actor)->test(UserShow::class, ['user' => $actor])
        ->set('roleToAssign', $role->id)
        ->call('assignRole')
        ->assertForbidden();
});
