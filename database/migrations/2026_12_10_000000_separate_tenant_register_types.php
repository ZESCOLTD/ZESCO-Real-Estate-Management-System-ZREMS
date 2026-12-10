<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_registers', function (Blueprint $table): void {
            $table->string('register_type', 32)->default('existing');
            $table->unique(['register_type', 'unit_key'], 'tenant_registers_type_unit_unique');
        });

        Schema::table('tenant_registers', function (Blueprint $table): void {
            $table->dropUnique('tenant_registers_unit_key_unique');
        });
    }

    public function down(): void
    {
        if (DB::table('tenant_registers')->select('unit_key')->groupBy('unit_key')->havingRaw('COUNT(*) > 1')->exists()) {
            throw new RuntimeException('Cannot roll back tenant register types while unit keys are duplicated across registers.');
        }

        Schema::table('tenant_registers', function (Blueprint $table): void {
            $table->unique('unit_key');
        });

        Schema::table('tenant_registers', function (Blueprint $table): void {
            $table->dropUnique('tenant_registers_type_unit_unique');
            $table->dropColumn('register_type');
        });
    }
};