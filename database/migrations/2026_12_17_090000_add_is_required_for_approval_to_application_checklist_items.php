<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('application_checklist_items', function (Blueprint $table) {
            if (! Schema::hasColumn('application_checklist_items', 'is_required_for_approval')) {
                $table->boolean('is_required_for_approval')->default(false)->after('requirement_level');
            }
        });
    }

    public function down(): void
    {
        Schema::table('application_checklist_items', function (Blueprint $table) {
            if (Schema::hasColumn('application_checklist_items', 'is_required_for_approval')) {
                $table->dropColumn('is_required_for_approval');
            }
        });
    }
};
