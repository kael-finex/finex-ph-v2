<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('compliance_screenings', function (Blueprint $table): void {
            $table->string('aml_status', 20)->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('compliance_screenings', function (Blueprint $table): void {
            $table->dropColumn('aml_status');
        });
    }
};
