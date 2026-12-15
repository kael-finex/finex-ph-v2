<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table): void {
            if (! Schema::hasColumn('leads', 'stage_entered_at')) {
                $table->timestamp('stage_entered_at')->nullable()->after('stage');
            }
        });

        $stageMap = [
            'lead' => 'new',
            'follow_up' => 'contacted',
            'interested' => 'contacted',
        ];

        $leads = DB::table('leads')->get(['id', 'stage', 'converted_opportunity_id', 'created_at', 'updated_at']);
        foreach ($leads as $lead) {
            $oldStage = (string) $lead->stage;
            $newStage = $stageMap[$oldStage] ?? $oldStage;

            DB::table('leads')
                ->where('id', $lead->id)
                ->update([
                    'stage' => $newStage,
                    'stage_entered_at' => $lead->updated_at ?? $lead->created_at ?? now(),
                ]);

            if ($oldStage !== $newStage) {
                DB::table('audit_logs')->insert([
                    'event_uuid' => (string) \Illuminate\Support\Str::uuid(),
                    'action' => 'crm_lead.stage_migrated_phase_8_2',
                    'resource_type' => \App\Models\Lead::class,
                    'resource_id' => $lead->id,
                    'old_values' => json_encode(['stage' => $oldStage]),
                    'new_values' => json_encode(['stage' => $newStage]),
                    'created_at' => now(),
                ]);
            }

            if ($newStage === 'converted' && empty($lead->converted_opportunity_id)) {
                DB::table('audit_logs')->insert([
                    'event_uuid' => (string) \Illuminate\Support\Str::uuid(),
                    'action' => 'crm_lead.conversion_inconsistency_detected',
                    'resource_type' => \App\Models\Lead::class,
                    'resource_id' => $lead->id,
                    'old_values' => json_encode(['stage' => $newStage, 'converted_opportunity_id' => null]),
                    'new_values' => json_encode(['note' => 'Converted lead has no linked converted_opportunity_id; not fabricated.']),
                    'created_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table): void {
            if (Schema::hasColumn('leads', 'stage_entered_at')) {
                $table->dropColumn('stage_entered_at');
            }
        });
    }
};
