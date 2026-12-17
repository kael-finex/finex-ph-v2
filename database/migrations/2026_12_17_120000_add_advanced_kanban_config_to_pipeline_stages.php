<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pipeline_stages', function (Blueprint $table): void {
            $table->json('stage_requirements')->nullable()->after('turnaround_hours');
            $table->json('stage_permissions')->nullable()->after('stage_requirements');
            $table->json('stage_automation')->nullable()->after('stage_permissions');
            $table->json('card_fields')->nullable()->after('stage_automation');
            $table->unsignedInteger('version_lock')->default(1)->after('card_fields');
        });
    }

    public function down(): void
    {
        Schema::table('pipeline_stages', function (Blueprint $table): void {
            $table->dropColumn([
                'stage_requirements',
                'stage_permissions',
                'stage_automation',
                'card_fields',
                'version_lock',
            ]);
        });
    }
};
