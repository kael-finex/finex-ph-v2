<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('credit_workflow_overrides', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('loan_application_id')->constrained('loan_applications')->restrictOnDelete();
            $table->foreignId('workflow_instance_id')->constrained('workflow_instances')->restrictOnDelete();
            $table->foreignId('workflow_transition_id')->constrained('workflow_transitions')->restrictOnDelete();
            $table->foreignId('workflow_step_id')->constrained('workflow_steps')->restrictOnDelete();
            $table->string('transition_code', 60);
            $table->json('missing_requirements');
            $table->text('reason');
            $table->foreignId('approved_by')->constrained('users')->restrictOnDelete();
            $table->string('status', 20)->default('pending');
            $table->timestamp('consumed_at')->nullable();
            $table->foreignId('consumed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('consumed_transition_history_id')->nullable()->constrained('workflow_transition_histories')->nullOnDelete();
            $table->timestamps();

            $table->index(['workflow_instance_id', 'workflow_transition_id', 'status'], 'credit_override_transition_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_workflow_overrides');
    }
};
