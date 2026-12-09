<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asset_registers', function (Blueprint $table) {
            $table->string('register_type', 32)->default('employee');
            $table->unique(['register_type', 'asset_number'], 'asset_registers_type_number_unique');
        });

        Schema::table('asset_registers', function (Blueprint $table) {
            $table->dropUnique('asset_registers_asset_number_unique');
        });
    }

    public function down(): void
    {
        if (DB::table('asset_registers')->select('asset_number')->groupBy('asset_number')->havingRaw('COUNT(*) > 1')->exists()) {
            throw new RuntimeException('Cannot roll back asset register types while asset numbers are duplicated across registers.');
        }

        Schema::table('asset_registers', function (Blueprint $table) {
            $table->unique('asset_number');
        });

        Schema::table('asset_registers', function (Blueprint $table) {
            $table->dropUnique('asset_registers_type_number_unique');
            $table->dropColumn('register_type');
        });
    }
};