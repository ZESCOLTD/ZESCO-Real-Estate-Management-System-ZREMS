<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            DB::table(config('permission.table_names.roles'))
                ->where('guard_name', 'web')
                ->whereIn(DB::raw('LOWER(name)'), [
                    'acquisition officer',
                    'due diligence officer',
                    'contract administrator',
                    'contract requester',
                    'contract supervisor',
                    'legal officer',
                    'procurement officer',
                ])
                ->delete();

            DB::table('team_roles')->whereRaw('LOWER(name) = ?', ['wayleave'])->delete();
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        throw new LogicException('Retired roles and their assignments cannot be restored without a database backup.');
    }
};
