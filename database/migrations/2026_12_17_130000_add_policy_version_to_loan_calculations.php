<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loan_calculations', function (Blueprint $table): void {
            $table->string('calculation_policy_version', 60)->default('finex-addon-v1')->after('config_status');
        });
    }

    public function down(): void
    {
        Schema::table('loan_calculations', function (Blueprint $table): void {
            $table->dropColumn('calculation_policy_version');
        });
    }
};
