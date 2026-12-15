<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('departments', function (Blueprint $table): void {
            if (! Schema::hasColumn('departments', 'unit_type')) {
                $table->string('unit_type', 32)->default('official_department')->after('is_active');
            }
        });

        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'default_workspace')) {
                $table->string('default_workspace', 120)->nullable()->after('account_status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (Schema::hasColumn('users', 'default_workspace')) {
                $table->dropColumn('default_workspace');
            }
        });

        Schema::table('departments', function (Blueprint $table): void {
            if (Schema::hasColumn('departments', 'unit_type')) {
                $table->dropColumn('unit_type');
            }
        });
    }
};
