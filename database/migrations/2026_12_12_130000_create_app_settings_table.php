<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('app_settings')) {
            Schema::create('app_settings', function (Blueprint $table) {
                $table->string('setting_key', 60)->primary();
                $table->string('setting_value', 100);
            });
        }

        if (! DB::table('app_settings')->where('setting_key', 'ui_label_case')->exists()) {
            DB::table('app_settings')->insert([
                'setting_key' => 'ui_label_case',
                'setting_value' => 'sentence',
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_settings');
    }
};
