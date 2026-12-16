<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_folders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('document_folders')->nullOnDelete();
            $table->string('name', 150);
            $table->string('scope', 40)->default('general')->index();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->boolean('is_archived')->default(false)->index();
            $table->timestamps();
        });

        Schema::table('documents', function (Blueprint $table) {
            $table->string('display_name', 255)->nullable()->after('title');
            $table->timestamp('archived_at')->nullable()->after('uploaded_by')->index();
            $table->foreignId('archived_by')->nullable()->after('archived_at')->constrained('users')->nullOnDelete();
            $table->foreignId('virtual_folder_id')->nullable()->after('archived_by')->constrained('document_folders')->nullOnDelete();
        });

        Schema::create('document_stars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('document_id')->nullable()->constrained('documents')->cascadeOnDelete();
            $table->string('folder_key', 160)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['user_id', 'document_id'], 'doc_stars_user_doc_uq');
            $table->unique(['user_id', 'folder_key'], 'doc_stars_user_folder_uq');
        });

        Schema::create('document_shares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('documents')->cascadeOnDelete();
            $table->foreignId('shared_by_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('shared_with_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('permission', 20)->default('view');
            $table->timestamp('revoked_at')->nullable()->index();
            $table->timestamps();

            $table->index(['shared_with_user_id', 'revoked_at'], 'doc_shares_recipient_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_shares');
        Schema::dropIfExists('document_stars');

        Schema::table('documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('virtual_folder_id');
            $table->dropConstrainedForeignId('archived_by');
            $table->dropColumn(['display_name', 'archived_at']);
        });

        Schema::dropIfExists('document_folders');
    }
};
