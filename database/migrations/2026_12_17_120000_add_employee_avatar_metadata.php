<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_profiles', function (Blueprint $table): void {
            $table->string('avatar_path', 255)->nullable()->after('hired_at');
            $table->string('avatar_mime', 80)->nullable()->after('avatar_path');
            $table->timestamp('avatar_updated_at')->nullable()->after('avatar_mime');
        });
    }

    public function down(): void
    {
        Schema::table('employee_profiles', function (Blueprint $table): void {
            $table->dropColumn(['avatar_path', 'avatar_mime', 'avatar_updated_at']);
        });
    }
};
