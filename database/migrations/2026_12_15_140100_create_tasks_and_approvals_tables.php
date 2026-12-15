<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflow_tasks', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('reference_no', 40)->unique();
            $table->foreignId('workflow_instance_id')->constrained('workflow_instances')->restrictOnDelete();
            $table->foreignId('workflow_step_id')->nullable()->constrained('workflow_steps')->restrictOnDelete();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_department_id')->nullable()->constrained('departments')->restrictOnDelete();
            $table->string('priority', 20)->default('normal')->index();
            $table->string('status', 30)->default('pending')->index();
            $table->foreignId('depends_on_task_id')->nullable()->constrained('workflow_tasks')->nullOnDelete();
            $table->date('start_date')->nullable();
            $table->date('due_date')->nullable()->index();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['assigned_user_id', 'status']);
            $table->index(['assigned_department_id', 'status']);
        });

        Schema::create('workflow_approval_requests', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('reference_no', 40)->unique();
            $table->foreignId('workflow_instance_id')->constrained('workflow_instances')->restrictOnDelete();
            $table->foreignId('workflow_step_id')->nullable()->constrained('workflow_steps')->restrictOnDelete();
            $table->string('approval_type', 60);
            $table->string('mode', 20)->default('sequential');
            $table->unsignedSmallInteger('required_count')->default(1);
            $table->string('status', 30)->default('pending')->index();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->restrictOnDelete();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'department_id']);
        });

        Schema::create('workflow_approval_decisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_request_id')->constrained('workflow_approval_requests')->restrictOnDelete();
            $table->foreignId('approver_id')->constrained('users')->restrictOnDelete();
            $table->unsignedSmallInteger('sequence_no')->default(1);
            $table->string('decision', 30);
            $table->string('reason', 500)->nullable();
            $table->foreignId('delegation_id')->nullable()->constrained('temporary_delegations')->nullOnDelete();
            $table->timestamp('decided_at')->useCurrent();

            $table->unique(['approval_request_id', 'approver_id'], 'wf_app_dec_req_approver_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_approval_decisions');
        Schema::dropIfExists('workflow_approval_requests');
        Schema::dropIfExists('workflow_tasks');
    }
};
