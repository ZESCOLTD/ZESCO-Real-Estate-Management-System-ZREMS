<?php

use App\Models\User;
use Database\Seeders\SuperAdministratorSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

test('the bootstrap seeder creates the requested administrator and grants all web permissions', function () {
    $unrelated = User::factory()->create();
    $permissions = collect(['dashboard.view', 'configuration.manage'])
        ->map(fn (string $name) => Permission::findOrCreate($name, 'web'));
    $password = Str::random(32);
    config(['windows-login.enabled' => false, 'fortify.bootstrap_admin_password' => $password]);

    $this->seed(SuperAdministratorSeeder::class);

    $admin = User::where('man_no', '77124')->sole();
    expect($admin->name)->toBe('Harold King Chomba')
        ->and(Hash::check($password, $admin->password))->toBeTrue()
        ->and($admin->hasRole('Super Administrator'))->toBeTrue()
        ->and($admin->hasAllPermissions($permissions))->toBeTrue()
        ->and($unrelated->fresh()->hasRole('Super Administrator'))->toBeFalse();

    $admin->assignRole(Role::findOrCreate('Existing role', 'web'));
    $hash = $admin->password;
    config(['fortify.bootstrap_admin_password' => null]);

    $this->seed(SuperAdministratorSeeder::class);

    expect($admin->fresh()->password)->toBe($hash)
        ->and($admin->fresh()->hasRole('Existing role'))->toBeTrue()
        ->and(User::where('man_no', '77124')->count())->toBe(1);
});

test('a new local administrator requires an explicit bootstrap password', function () {
    Permission::findOrCreate('dashboard.view', 'web');
    config(['windows-login.enabled' => false, 'fortify.bootstrap_admin_password' => null]);

    expect(fn () => $this->seed(SuperAdministratorSeeder::class))
        ->toThrow(RuntimeException::class, 'Set ZREMS_BOOTSTRAP_ADMIN_PASSWORD');

    $this->assertDatabaseMissing('users', ['man_no' => '77124']);
});

test('the bootstrap seeder provisions an Active Directory account without a configured local password', function () {
    Permission::findOrCreate('dashboard.view', 'web');
    config(['windows-login.enabled' => true, 'fortify.bootstrap_admin_password' => null]);

    $this->seed(SuperAdministratorSeeder::class);

    expect(User::where('man_no', '77124')->sole()->hasPermissionTo('dashboard.view'))->toBeTrue();
});
