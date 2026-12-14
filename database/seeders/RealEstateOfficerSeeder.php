<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RealEstateOfficerSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $senior = Role::findByName('Senior Real Estate Officer', 'web');
            $permissions = $senior->permissions;

            if ($permissions->isEmpty()) {
                throw new RuntimeException('Senior Real Estate Officer has no permissions to copy.');
            }

            Role::findOrCreate('Real Estate Officer', 'web')->syncPermissions($permissions);
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
