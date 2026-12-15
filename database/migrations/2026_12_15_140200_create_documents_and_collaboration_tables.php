<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 150);
            $table->string('category', 80);
            $table->string('pack_type', 40)->nullable();
            $table->string('allowed_mimes', 255)->default('application/pdf,image/jpeg,image/png');
            $table->unsignedInteger('max_size_kb')->default(10240);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('workflow_document_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_version_id')->constrained('workflow_versions')->restrictOnDelete();
            $table->foreignId('workflow_step_id')->constrained('workflow_steps')->restrictOnDelete();
            $table->foreignId('document_type_id')->constrained('document_types')->restrictOnDelete();
            $table->boolean('is_mandatory')->default(true);
            $table->timestamps();

            $table->unique(['workflow_step_id', 'document_type_id'], 'wf_doc_req_step_type_uq');
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('reference_no', 40)->unique();
            $table->foreignId('document_type_id')->constrained('document_types')->restrictOnDelete();
            $table->string('subject_type', 80);
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->foreignId('workflow_instance_id')->nullable()->constrained('workflow_instances')->restrictOnDelete();
            $table->string('title', 200);
            $table->string('status', 30)->default('submitted')->index();
            $table->unsignedInteger('current_version_no')->default(1);
            $table->string('physical_custody_location', 120)->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['workflow_instance_id', 'status']);
            $table->index(['subject_type', 'subject_id']);
        });

        Schema::create('document_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('documents')->restrictOnDelete();
            $table->unsignedInteger('version_no');
            $table->string('original_filename', 255);
            $table->string('safe_filename', 255);
            $table->string('storage_disk', 40)->default('local');
            $table->string('storage_path', 255);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->char('sha256_hash', 64);
            $table->string('scan_status', 30)->default('quarantined');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['document_id', 'version_no']);
        });

        Schema::create('document_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('documents')->restrictOnDelete();
            $table->foreignId('document_version_id')->constrained('document_versions')->restrictOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();
            $table->string('decision', 30);
            $table->text('remarks')->nullable();
            $table->timestamp('reviewed_at')->useCurrent();
        });

        Schema::create('document_access_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('documents')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('action', 20);
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('accessed_at')->useCurrent();
        });

        Schema::create('record_followers', function (Blueprint $table) {
            $table->id();
            $table->string('followable_type', 80);
            $table->unsignedBigInteger('followable_id');
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['followable_type', 'followable_id', 'user_id'], 'rec_followers_uq');
        });

        Schema::create('record_comments', function (Blueprint $table) {
            $table->id();
            $table->string('commentable_type', 80);
            $table->unsignedBigInteger('commentable_id');
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body');
            $table->boolean('is_system_generated')->default(false);
            $table->json('mentions')->nullable();
            $table->timestamps();

            $table->index(['commentable_type', 'commentable_id']);
        });

        Schema::create('record_activities', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('activitable_type', 80);
            $table->unsignedBigInteger('activitable_id');
            $table->foreignId('assigned_to')->constrained('users')->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('activity_type', 40);
            $table->string('summary', 200);
            $table->text('description')->nullable();
            $table->date('scheduled_date');
            $table->time('scheduled_time')->nullable();
            $table->timestamp('due_at')->nullable()->index();
            $table->string('status', 30)->default('planned')->index();
            $table->timestamp('completed_at')->nullable();
            $table->text('outcome_notes')->nullable();
            $table->timestamps();

            $table->index(['activitable_type', 'activitable_id']);
            $table->index(['assigned_to', 'status', 'scheduled_date']);
        });

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            $table->string('color', 20)->default('blue');
            $table->timestamps();
        });

        Schema::create('taggables', function (Blueprint $table) {
            $table->foreignId('tag_id')->constrained('tags')->cascadeOnDelete();
            $table->string('taggable_type', 80);
            $table->unsignedBigInteger('taggable_id');

            $table->unique(['tag_id', 'taggable_type', 'taggable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('taggables');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('record_activities');
        Schema::dropIfExists('record_comments');
        Schema::dropIfExists('record_followers');
        Schema::dropIfExists('document_access_logs');
        Schema::dropIfExists('document_reviews');
        Schema::dropIfExists('document_versions');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('workflow_document_requirements');
        Schema::dropIfExists('document_types');
    }
};
