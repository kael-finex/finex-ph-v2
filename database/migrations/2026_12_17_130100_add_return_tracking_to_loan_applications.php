<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loan_applications', function (Blueprint $table): void {
            $table->unsignedInteger('return_count')->default(0)->after('lost_reason');
            $table->text('last_return_reason')->nullable()->after('return_count');
        });
    }

    public function down(): void
    {
        Schema::table('loan_applications', function (Blueprint $table): void {
            $table->dropColumn(['return_count', 'last_return_reason']);
        });
    }
};
