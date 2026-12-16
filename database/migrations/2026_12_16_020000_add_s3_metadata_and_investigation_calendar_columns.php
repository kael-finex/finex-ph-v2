<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('document_versions', function (Blueprint $table): void {
            if (! Schema::hasColumn('document_versions', 'bucket')) {
                $table->string('bucket', 120)->nullable()->after('storage_disk');
            }
            if (! Schema::hasColumn('document_versions', 's3_version_id')) {
                $table->string('s3_version_id', 160)->nullable()->after('storage_path');
            }
        });

        Schema::table('documents', function (Blueprint $table): void {
            if (! Schema::hasColumn('documents', 'requirement_uuid')) {
                $table->string('requirement_uuid', 64)->nullable()->after('workflow_instance_id');
            }
            if (! Schema::hasColumn('documents', 'checklist_item_id')) {
                $table->unsignedBigInteger('checklist_item_id')->nullable()->after('requirement_uuid');
            }
        });

        Schema::table('credit_investigations', function (Blueprint $table): void {
            if (! Schema::hasColumn('credit_investigations', 'scheduled_date')) {
                $table->date('scheduled_date')->nullable()->after('location_summary');
            }
            if (! Schema::hasColumn('credit_investigations', 'start_time')) {
                $table->string('start_time', 10)->nullable()->after('scheduled_date');
            }
            if (! Schema::hasColumn('credit_investigations', 'end_time')) {
                $table->string('end_time', 10)->nullable()->after('start_time');
            }
            if (! Schema::hasColumn('credit_investigations', 'location')) {
                $table->string('location', 255)->nullable()->after('end_time');
            }
            if (! Schema::hasColumn('credit_investigations', 'appointment_status')) {
                $table->string('appointment_status', 32)->default('scheduled')->after('location');
            }
            if (! Schema::hasColumn('credit_investigations', 'rescheduled_from_id')) {
                $table->unsignedBigInteger('rescheduled_from_id')->nullable()->after('appointment_status');
            }
            if (! Schema::hasColumn('credit_investigations', 'cancellation_reason')) {
                $table->text('cancellation_reason')->nullable()->after('rescheduled_from_id');
            }
            if (! Schema::hasColumn('credit_investigations', 'notes')) {
                $table->text('notes')->nullable()->after('cancellation_reason');
            }
            if (! Schema::hasColumn('credit_investigations', 'document_id')) {
                $table->unsignedBigInteger('document_id')->nullable()->after('notes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('credit_investigations', function (Blueprint $table): void {
            foreach ([
                'document_id', 'notes', 'cancellation_reason', 'rescheduled_from_id',
                'appointment_status', 'location', 'end_time', 'start_time', 'scheduled_date',
            ] as $col) {
                if (Schema::hasColumn('credit_investigations', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
        Schema::table('documents', function (Blueprint $table): void {
            foreach (['checklist_item_id', 'requirement_uuid'] as $col) {
                if (Schema::hasColumn('documents', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
        Schema::table('document_versions', function (Blueprint $table): void {
            foreach (['s3_version_id', 'bucket'] as $col) {
                if (Schema::hasColumn('document_versions', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
