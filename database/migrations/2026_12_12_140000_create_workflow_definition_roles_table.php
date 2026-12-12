<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('workflow_definition_roles')) {
            return;
        }

        Schema::create('workflow_definition_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('workflow_step_id');
            $table->string('phris_role_id', 60);
            $table->primary('workflow_step_id', 'wf_def_roles_pk');
            $table->foreign('workflow_step_id', 'wf_def_roles_step_fk')
                ->references('id')->on('workflow_steps')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_definition_roles');
    }
};
