<?php

use App\Livewire\Configurations\Roles\Index;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

test('the roles page uses the shared header and register', function () {
    Role::create(['name' => 'Asset Reviewer', 'guard_name' => 'web']);

    $this->actingAs(User::factory()->create())
        ->get(route('configurations.roles.index'))
        ->assertOk()
        ->assertSee('aria-current="page">Roles &amp; permissions</span>', false)
        ->assertSee('assets-dashboard/css/app-register.css')
        ->assertSeeText('Roles register')
        ->assertSeeText('Asset Reviewer');
});

test('the roles register filters roles and counts distinct users with assignments', function () {
    $reviewer = Role::create(['name' => 'Asset Reviewer', 'guard_name' => 'web']);
    $manager = Role::create(['name' => 'Project Manager', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->assignRole($reviewer, $manager);
    User::factory()->create();

    Livewire::test(Index::class)
        ->assertViewHas('assignedUsersCount', 1)
        ->set('search', 'Reviewer')
        ->assertViewHas('totalRoles', 2)
        ->assertSeeText('Asset Reviewer')
        ->assertDontSeeText('Project Manager')
        ->set('search', 'No such role')
        ->assertSeeText('No roles match your search.');
});

test('selecting a role previews only its granted permissions', function () {
    $review = Permission::create(['name' => 'register.review', 'guard_name' => 'web']);
    Permission::create(['name' => 'register.approve', 'guard_name' => 'web']);
    $reviewer = Role::create(['name' => 'Asset Reviewer', 'guard_name' => 'web']);
    $reviewer->givePermissionTo($review);
    $manager = Role::create(['name' => 'Project Manager', 'guard_name' => 'web']);

    Livewire::test(Index::class)
        ->assertSeeText('Permissions for Project Manager')
        ->call('selectRole', $reviewer->id)
        ->assertSeeText('Permissions for Asset Reviewer')
        ->assertSeeText('1 of 2 permissions granted')
        ->assertSeeHtml('disabled checked')
        ->call('selectRole', $manager->id)
        ->assertSeeText('0 of 2 permissions granted')
        ->assertDontSeeHtml('disabled checked');
});

test('the user count opens a paginated list without changing the selected role', function () {
    Gate::define('configuration.manage', fn (User $user) => true);
    $reviewer = Role::create(['name' => 'Asset Reviewer', 'guard_name' => 'web']);
    $manager = Role::create(['name' => 'Project Manager', 'guard_name' => 'web']);
    $admin = User::factory()->create(['name' => 'Not a role member']);
    $members = User::factory()->count(15)->create(['name' => 'First Page Member']);
    $members->each(fn (User $member) => $member->assignRole($reviewer));
    User::factory()->create(['name' => 'Last Page Member'])->assignRole($reviewer);

    Livewire::actingAs($admin)->test(Index::class)
        ->assertSeeHtml('aria-label="View 16 users assigned to Asset Reviewer"')
        ->assertDontSeeText('First Page Member')
        ->call('selectRole', $manager->id)
        ->call('showMembers', $reviewer->id)
        ->assertDispatched('show-role-members')
        ->assertSeeText('Users assigned to Asset Reviewer')
        ->assertSeeText('Permissions for Project Manager')
        ->assertSeeText('First Page Member')
        ->assertDontSeeText('Not a role member')
        ->call('setPage', 2, 'membersPage')
        ->assertSeeText('Last Page Member')
        ->assertDontSeeText('First Page Member')
        ->call('closeMembers')
        ->assertDontSeeText('Last Page Member')
        ->call('showMembers', $manager->id)
        ->assertSeeText('No users are assigned to this role.');
});

test('role membership lists require permission to manage configuration', function () {
    Gate::before(fn (User $user, string $ability) => $ability === 'configuration.manage' ? false : null);
    $role = Role::create(['name' => 'Asset Reviewer', 'guard_name' => 'web']);

    Livewire::actingAs(User::factory()->create())->test(Index::class)
        ->assertDontSeeHtml('aria-haspopup="dialog"')
        ->call('showMembers', $role->id)
        ->assertForbidden();
});

test('the shared role editor creates and updates assigned permissions', function () {
    $permission = Permission::create(['name' => 'register.review', 'guard_name' => 'web']);

    $component = Livewire::test(Index::class)
        ->call('create')
        ->assertDispatched('show-create-modal')
        ->assertSeeHtml('wire:submit="save"')
        ->set('name', 'Asset Reviewer')
        ->call('selectAllPermissions')
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('close-modal');

    $role = Role::findByName('Asset Reviewer');
    expect($role->hasPermissionTo($permission))->toBeTrue();

    $component
        ->call('edit', $role->id)
        ->assertDispatched('show-edit-modal')
        ->assertSeeHtml('wire:submit="update"')
        ->call('clearPermissions')
        ->call('update')
        ->assertHasNoErrors()
        ->assertDispatched('close-modal');

    expect($role->fresh()->permissions)->toBeEmpty();
});
