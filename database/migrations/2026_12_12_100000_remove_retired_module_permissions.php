<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        $modules = [
            'acquisition_approvals',
            'acquisition_requests',
            'due_diligence',
            'due_diligence_approvals',
            'gis_land_parcels',
            'gis_mapping',
            'wayleaves',
        ];

        $table = config('permission.table_names.permissions');

        // The foreign keys cascade to role and direct user grants, but not role memberships.
        DB::table($table)->where(function ($query) use ($modules) {
            foreach ($modules as $module) {
                $query->orWhereRaw("LOWER(name) LIKE ? ESCAPE '!'", [str_replace('_', '!_', $module).'.%']);
            }
        })->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        throw new LogicException('Retired permissions and their grants cannot be restored without a database backup.');
    }
};
