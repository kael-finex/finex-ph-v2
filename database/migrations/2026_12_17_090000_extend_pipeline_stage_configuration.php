<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('pipeline_stages', function (Blueprint $table): void {
            $table->text('description')->nullable();
            $table->string('classification', 32)->default('custom');
            $table->boolean('is_protected')->default(false);
            $table->timestamp('archived_at')->nullable();
            $table->boolean('required_remarks')->default(false);
            $table->unsignedInteger('turnaround_hours')->nullable();
            $table->index(['pipeline_key', 'is_active', 'archived_at'], 'pipeline_stage_visibility_idx');
        });
    }

    public function down(): void
    {
        Schema::table('pipeline_stages', function (Blueprint $table): void {
            $table->dropIndex('pipeline_stage_visibility_idx');
            $table->dropColumn(['description', 'classification', 'is_protected', 'archived_at', 'required_remarks', 'turnaround_hours']);
        });
    }
};
