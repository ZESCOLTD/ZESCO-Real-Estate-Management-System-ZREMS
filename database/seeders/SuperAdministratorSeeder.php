<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class SuperAdministratorSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = Permission::query()->where('guard_name', 'web')->get();

        if ($permissions->isEmpty()) {
            throw new RuntimeException('Seed the application permissions before bootstrapping the administrator.');
        }

        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        DB::transaction(function () use ($permissions): void {
            $user = User::withTrashed()->where('man_no', '77124')->first();

            if ($user?->trashed()) {
                throw new RuntimeException('The bootstrap administrator account has been deleted. Review it in User Management before proceeding.');
            }

            $user ??= User::create([
                'man_no' => '77124',
                'name' => 'Harold King Chomba',
                'password' => Hash::make($this->initialPassword()),
            ]);

            $role = Role::findOrCreate('Super Administrator', 'web');
            $role->syncPermissions($permissions);
            $user->assignRole($role);
        });

        $registrar->forgetCachedPermissions();
        $this->command?->info('Super Administrator permissions assigned to Man Number 77124.');
    }

    private function initialPassword(): string
    {
        if (config('windows-login.enabled')) {
            return Str::random(48);
        }

        $password = config('fortify.bootstrap_admin_password');

        if (! is_string($password) || strlen($password) < 16 || strlen($password) > 72) {
            throw new RuntimeException('Set ZREMS_BOOTSTRAP_ADMIN_PASSWORD to a strong password of 16 to 72 bytes before creating the administrator in local sign-in mode.');
        }

        return $password;
    }
}
