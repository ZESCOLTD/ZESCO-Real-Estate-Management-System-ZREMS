<?php

use App\Support\OracleMigrationIds;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        OracleMigrationIds::ensure('tenant_onboarding_applications', 'tenant_onboard_app_id_seq', 'tenant_onboard_app_id_trg');
    }

    public function down(): void
    {
        // Keep IDs working until the migration that owns the table rolls back.
    }
};
