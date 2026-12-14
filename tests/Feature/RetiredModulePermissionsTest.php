<?php

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

test('retiring module permissions removes their grants but preserves role memberships and other grants', function (
    string $file, string $retiredName, string $retainedName,
) {
    $role = Role::create(['name' => 'Example Officer', 'guard_name' => 'web']);
    $user = User::factory()->create()->assignRole($role);
    $retired = Permission::create(['name' => $retiredName, 'guard_name' => 'web']);
    $retained = Permission::create(['name' => $retainedName, 'guard_name' => 'web']);
    $role->givePermissionTo($retired, $retained);
    $user->givePermissionTo($retired);

    $migration = require database_path('migrations/'.$file);
    $migration->up();
    $migration->up();

    $this->assertModelMissing($retired);
    $this->assertDatabaseMissing('role_has_permissions', ['permission_id' => $retired->id]);
    $this->assertDatabaseMissing('model_has_permissions', ['permission_id' => $retired->id]);
    expect($user->fresh()->hasRole($role))->toBeTrue();
    expect($role->fresh()->hasPermissionTo($retained))->toBeTrue();
})->with([
    'GIS' => ['2026_12_12_100000_remove_retired_module_permissions.php', 'gis_mapping.view', 'gisXmapping.view'],
    'Contracts' => ['2026_12_12_110000_remove_contracts_permissions.php', 'contracts.requests.view', 'contracts_archive.view'],
]);

test('retiring module roles removes their assignments and preserves unrelated roles', function () {
    $retired = Role::create(['name' => 'Contract Administrator', 'guard_name' => 'web']);
    $gis = Role::create(['name' => 'GIS Officer', 'guard_name' => 'web']);
    $user = User::factory()->create()->assignRole($retired, $gis);
    $permission = Permission::create(['name' => 'dashboard.view', 'guard_name' => 'web']);
    $retired->givePermissionTo($permission);
    $teamRoleId = DB::table('team_roles')->insertGetId(['name' => 'Wayleave']);

    $migration = require database_path('migrations/2026_12_12_120000_remove_retired_module_roles.php');
    $migration->up();
    $migration->up();

    $this->assertModelMissing($retired);
    $this->assertDatabaseMissing('model_has_roles', ['role_id' => $retired->id]);
    $this->assertDatabaseMissing('role_has_permissions', ['role_id' => $retired->id]);
    $this->assertDatabaseMissing('team_roles', ['id' => $teamRoleId]);
    expect($user->fresh()->hasRole($gis))->toBeTrue();
    $this->assertModelExists($permission);
});

test('role seeding does not recreate retired module permissions or roles', function () {
    $this->seed(RolePermissionSeeder::class);

    expect(Permission::pluck('name')->filter(fn (string $name) => preg_match(
        '/^(?:acquisition_approvals|acquisition_requests|contracts|due_diligence(?:_approvals)?|gis_land_parcels|gis_mapping|wayleaves)\./',
        $name,
    )))->toBeEmpty();
    expect(Role::findByName('GIS Officer')->hasPermissionTo('asset_register.view'))->toBeTrue();
    expect(Role::whereIn('name', [
        'Acquisition Officer',
        'Due Diligence Officer',
        'Contract Administrator',
        'Contract Requester',
        'Contract Supervisor',
        'Legal Officer',
        'Procurement Officer',
    ])->exists())->toBeFalse();
    $this->assertDatabaseMissing('team_roles', ['name' => 'Wayleave']);
});
