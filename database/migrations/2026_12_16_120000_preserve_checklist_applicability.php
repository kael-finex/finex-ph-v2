<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lead_checklist_items', fn (Blueprint $t) => $t->string('applicability_status', 32)->nullable());
        Schema::table('application_checklist_items', function (Blueprint $t) {
            $t->string('applicability_status', 32)->nullable();
            $t->string('pack_group', 32)->default('completion');
            $t->boolean('is_provisional')->default(false);
            $t->boolean('is_superseded')->default(false);
        });
        DB::table('requirement_catalog_items')->orderBy('id')->chunkById(200, function ($items) {
            foreach ($items as $item) {
                DB::table('application_checklist_items')->where('requirement_catalog_item_id', $item->id)->update([
                    'pack_group' => $item->pack_group,
                    'is_provisional' => $item->cad_review_status === 'provisional_draft',
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('application_checklist_items', fn (Blueprint $t) => $t->dropColumn(['applicability_status', 'pack_group', 'is_provisional', 'is_superseded']));
        Schema::table('lead_checklist_items', fn (Blueprint $t) => $t->dropColumn('applicability_status'));
    }
};
