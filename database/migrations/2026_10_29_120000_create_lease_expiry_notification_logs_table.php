<?php

use App\Support\OracleMigrationIds;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lease_expiry_notification_logs')) {
            Schema::create('lease_expiry_notification_logs', function (Blueprint $table) {
                if (Schema::getConnection()->getDriverName() === 'oracle') {
                    $table->unsignedBigInteger('id')->primary();
                } else {
                    $table->id();
                }
                $table->foreignId('lease_agreement_id')->constrained();
                $table->foreignId('recipient_id')->nullable()->constrained('users')->nullOnDelete();
                $table->unsignedSmallInteger('days_before_end');
                $table->date('lease_end_date');
                $table->timestamp('queued_at');
                $table->timestamps();

                $table->unique(
                    ['lease_agreement_id', 'days_before_end', 'lease_end_date'],
                    'lease_expiry_notice_once_unique'
                );
            });
        }

        OracleMigrationIds::ensure('lease_expiry_notification_logs', 'lease_expiry_log_id_seq', 'lease_expiry_log_id_trg');
    }

    public function down(): void
    {
        Schema::dropIfExists('lease_expiry_notification_logs');
        OracleMigrationIds::dropSequence('lease_expiry_log_id_seq');
    }
};