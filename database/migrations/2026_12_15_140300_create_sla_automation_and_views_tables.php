<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflow_sla_policies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_version_id')->constrained('workflow_versions')->restrictOnDelete();
            $table->foreignId('workflow_phase_id')->nullable()->constrained('workflow_phases')->restrictOnDelete();
            $table->foreignId('workflow_step_id')->nullable()->constrained('workflow_steps')->restrictOnDelete();
            $table->string('name', 120);
            $table->string('clock_basis', 40)->default('unresolved_pending_confirmation');
            $table->unsignedInteger('warning_hours');
            $table->unsignedInteger('deadline_hours');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('workflow_sla_instances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_instance_id')->constrained('workflow_instances')->restrictOnDelete();
            $table->foreignId('sla_policy_id')->constrained('workflow_sla_policies')->restrictOnDelete();
            $table->string('status', 30)->default('on_track')->index();
            $table->timestamp('started_at');
            $table->timestamp('paused_at')->nullable();
            $table->unsignedBigInteger('accumulated_pause_seconds')->default(0);
            $table->timestamp('warning_at');
            $table->timestamp('due_at')->index();
            $table->timestamp('breached_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('last_notified_state', 30)->nullable();
            $table->timestamps();
        });

        Schema::create('workflow_sla_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sla_instance_id')->constrained('workflow_sla_instances')->restrictOnDelete();
            $table->string('event_type', 40);
            $table->timestamp('occurred_at')->useCurrent();
            $table->json('metadata')->nullable();
        });

        Schema::create('workflow_automations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_version_id')->constrained('workflow_versions')->restrictOnDelete();
            $table->string('name', 120);
            $table->string('trigger_event', 60);
            $table->string('action_type', 60);
            $table->json('action_config');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('workflow_automation_executions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('automation_id')->constrained('workflow_automations')->restrictOnDelete();
            $table->foreignId('workflow_instance_id')->constrained('workflow_instances')->restrictOnDelete();
            $table->string('idempotency_key', 120)->unique();
            $table->string('status', 30);
            $table->timestamp('executed_at')->useCurrent();
        });

        Schema::create('user_view_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('module_key', 60);
            $table->string('default_view', 30)->default('kanban');
            $table->string('group_by', 60)->nullable();
            $table->json('collapsed_columns')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'module_key']);
        });

        Schema::create('saved_filters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('module_key', 60);
            $table->string('name', 100);
            $table->json('filter_payload');
            $table->boolean('is_favorite')->default(false);
            $table->boolean('is_shared')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'module_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_filters');
        Schema::dropIfExists('user_view_preferences');
        Schema::dropIfExists('workflow_automation_executions');
        Schema::dropIfExists('workflow_automations');
        Schema::dropIfExists('workflow_sla_events');
        Schema::dropIfExists('workflow_sla_instances');
        Schema::dropIfExists('workflow_sla_policies');
    }
};
