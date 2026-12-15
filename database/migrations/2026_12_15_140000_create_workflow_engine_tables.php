<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflow_definitions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->string('domain', 80);
            $table->foreignId('owning_department_id')->nullable()->constrained('departments')->restrictOnDelete();
            $table->string('status', 30)->default('draft')->index();
            $table->boolean('is_template')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('workflow_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_definition_id')->constrained('workflow_definitions')->restrictOnDelete();
            $table->unsignedInteger('version_no');
            $table->string('status', 30)->default('draft')->index();
            $table->boolean('is_locked')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['workflow_definition_id', 'version_no']);
        });

        Schema::create('workflow_phases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_version_id')->constrained('workflow_versions')->restrictOnDelete();
            $table->string('code', 30);
            $table->string('name', 120);
            $table->unsignedInteger('sequence');
            $table->string('color', 30)->default('slate');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['workflow_version_id', 'code']);
        });

        Schema::create('workflow_stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_version_id')->constrained('workflow_versions')->restrictOnDelete();
            $table->foreignId('workflow_phase_id')->nullable()->constrained('workflow_phases')->restrictOnDelete();
            $table->string('code', 40);
            $table->string('name', 120);
            $table->unsignedInteger('sequence');
            $table->string('color', 30)->default('blue');
            $table->text('description')->nullable();
            $table->boolean('is_terminal')->default(false);
            $table->timestamps();

            $table->unique(['workflow_version_id', 'code']);
        });

        Schema::create('workflow_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_version_id')->constrained('workflow_versions')->restrictOnDelete();
            $table->foreignId('workflow_phase_id')->nullable()->constrained('workflow_phases')->restrictOnDelete();
            $table->foreignId('workflow_stage_id')->nullable()->constrained('workflow_stages')->restrictOnDelete();
            $table->string('step_code', 40);
            $table->string('title', 160);
            $table->unsignedInteger('sequence');
            $table->string('responsible_role', 100)->nullable();
            $table->foreignId('responsible_department_id')->nullable()->constrained('departments')->restrictOnDelete();
            $table->boolean('is_mandatory_gate')->default(false);
            $table->boolean('requires_approval')->default(false);
            $table->unsignedSmallInteger('required_approval_count')->default(1);
            $table->unsignedInteger('tat_hours')->nullable();
            $table->timestamps();

            $table->unique(['workflow_version_id', 'step_code']);
        });

        Schema::create('workflow_transitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_version_id')->constrained('workflow_versions')->restrictOnDelete();
            $table->foreignId('from_step_id')->constrained('workflow_steps')->restrictOnDelete();
            $table->foreignId('to_step_id')->constrained('workflow_steps')->restrictOnDelete();
            $table->string('code', 60);
            $table->string('name', 120);
            $table->string('transition_type', 30)->default('forward');
            $table->string('required_permission', 80)->nullable();
            $table->boolean('requires_approval')->default(false);
            $table->boolean('requires_all_mandatory_docs')->default(false);
            $table->boolean('requires_all_tasks')->default(false);
            $table->boolean('requires_reason')->default(false);
            $table->timestamps();

            $table->unique(['workflow_version_id', 'code']);
        });

        Schema::create('workflow_instances', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('reference_no', 40)->unique();
            $table->foreignId('workflow_definition_id')->constrained('workflow_definitions')->restrictOnDelete();
            $table->foreignId('workflow_version_id')->constrained('workflow_versions')->restrictOnDelete();
            $table->string('subject_type', 80);
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('title', 200);
            $table->foreignId('current_phase_id')->nullable()->constrained('workflow_phases')->restrictOnDelete();
            $table->foreignId('current_stage_id')->nullable()->constrained('workflow_stages')->restrictOnDelete();
            $table->foreignId('current_step_id')->nullable()->constrained('workflow_steps')->restrictOnDelete();
            $table->foreignId('assigned_department_id')->nullable()->constrained('departments')->restrictOnDelete();
            $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('priority', 20)->default('normal')->index();
            $table->string('status', 30)->default('active')->index();
            $table->boolean('is_demo')->default(false);
            $table->unsignedInteger('version_lock')->default(1);
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason', 255)->nullable();
            $table->string('exception_status', 60)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['workflow_version_id', 'current_stage_id', 'status'], 'wf_inst_kanban_idx');
            $table->index(['assigned_department_id', 'status']);
            $table->index(['subject_type', 'subject_id']);
        });

        Schema::create('workflow_transition_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_instance_id')->constrained('workflow_instances')->restrictOnDelete();
            $table->foreignId('workflow_transition_id')->nullable()->constrained('workflow_transitions')->restrictOnDelete();
            $table->foreignId('from_step_id')->nullable()->constrained('workflow_steps')->restrictOnDelete();
            $table->foreignId('to_step_id')->constrained('workflow_steps')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->restrictOnDelete();
            $table->string('idempotency_key', 100)->unique();
            $table->string('reason', 500)->nullable();
            $table->unsignedBigInteger('approval_request_id')->nullable();
            $table->string('correlation_id', 64);
            $table->timestamp('transitioned_at')->useCurrent();

            $table->index(['workflow_instance_id', 'transitioned_at'], 'wf_hist_inst_time_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_transition_histories');
        Schema::dropIfExists('workflow_instances');
        Schema::dropIfExists('workflow_transitions');
        Schema::dropIfExists('workflow_steps');
        Schema::dropIfExists('workflow_stages');
        Schema::dropIfExists('workflow_phases');
        Schema::dropIfExists('workflow_versions');
        Schema::dropIfExists('workflow_definitions');
    }
};
