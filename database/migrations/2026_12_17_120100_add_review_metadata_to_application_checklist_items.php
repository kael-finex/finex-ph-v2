<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('application_checklist_items', function (Blueprint $table): void {
            $table->date('issued_at')->nullable()->after('document_id');
            $table->date('expires_at')->nullable()->after('issued_at');
            $table->text('return_reason')->nullable()->after('notes');
            $table->timestamp('returned_at')->nullable()->after('return_reason');
        });
    }

    public function down(): void
    {
        Schema::table('application_checklist_items', function (Blueprint $table): void {
            $table->dropColumn(['issued_at', 'expires_at', 'return_reason', 'returned_at']);
        });
    }
};
