<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workflow_tasks', function (Blueprint $table): void {
            $table->string('required_role', 120)->nullable()->after('description');
            $table->string('assignment_role_snapshot', 120)->nullable()->after('assigned_user_id');
            $table->foreignId('delegated_from_user_id')->nullable()->after('assigned_department_id')->constrained('users')->nullOnDelete();
            $table->timestamp('delegated_at')->nullable()->after('delegated_from_user_id');
            $table->string('delegation_note', 500)->nullable()->after('delegated_at');

            $table->index(['required_role', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('workflow_tasks', function (Blueprint $table): void {
            $table->dropIndex(['required_role', 'status']);
            $table->dropConstrainedForeignId('delegated_from_user_id');
            $table->dropColumn([
                'required_role',
                'assignment_role_snapshot',
                'delegated_at',
                'delegation_note',
            ]);
        });
    }
};
