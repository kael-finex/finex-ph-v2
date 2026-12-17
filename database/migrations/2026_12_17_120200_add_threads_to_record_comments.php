<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('record_comments', function (Blueprint $table): void {
            $table->foreignId('parent_comment_id')->nullable()->after('author_id')->constrained('record_comments')->nullOnDelete();
            $table->index(['commentable_type', 'commentable_id', 'parent_comment_id'], 'record_comments_thread_idx');
        });
    }

    public function down(): void
    {
        Schema::table('record_comments', function (Blueprint $table): void {
            $table->dropIndex('record_comments_thread_idx');
            $table->dropForeign(['parent_comment_id']);
            $table->dropColumn('parent_comment_id');
        });
    }
};
