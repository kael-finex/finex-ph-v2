<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('credit_investigations', function (Blueprint $table): void {
            $table->foreignId('photos_document_id')->nullable()->constrained('documents')->nullOnDelete()->after('document_id');
            $table->foreignId('barangay_verification_document_id')->nullable()->constrained('documents')->nullOnDelete()->after('photos_document_id');
            $table->foreignId('business_permit_office_verification_document_id')->nullable()->constrained('documents')->nullOnDelete()->after('barangay_verification_document_id');
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete()->after('reviewed_at');
            $table->timestamp('submitted_at')->nullable()->after('submitted_by');
            $table->string('verification_status', 30)->default('pending')->after('submitted_at');
            $table->text('verification_notes')->nullable()->after('verification_status');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete()->after('verification_notes');
            $table->timestamp('verified_at')->nullable()->after('verified_by');
        });
    }

    public function down(): void
    {
        Schema::table('credit_investigations', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('photos_document_id');
            $table->dropConstrainedForeignId('barangay_verification_document_id');
            $table->dropConstrainedForeignId('business_permit_office_verification_document_id');
            $table->dropConstrainedForeignId('submitted_by');
            $table->dropColumn(['submitted_at', 'verification_status', 'verification_notes', 'verified_at']);
            $table->dropConstrainedForeignId('verified_by');
        });
    }
};
