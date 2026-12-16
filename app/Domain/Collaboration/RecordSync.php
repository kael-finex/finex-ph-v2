<?php

namespace App\Domain\Collaboration;

use App\Events\WorkflowSynchronized;
use App\Models\Document;
use App\Models\Lead;
use App\Models\LoanApplication;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class RecordSync
{
    public static function queue(Lead|LoanApplication $record, string $event): void
    {
        DB::afterCommit(function () use ($record, $event) {
            $record = $record->fresh();
            if (! $record) {
                return;
            }
            $users = array_unique(array_filter([$record->assigned_cro_id, $record instanceof LoanApplication ? $record->assigned_cad_id : null]));
            if ($record instanceof LoanApplication) {
                $users = array_unique(array_merge($users, $record->investigations()->pluck('assigned_investigator_id')->filter()->all(), User::query()->whereHas('roles', fn ($q) => $q->whereIn('name', ['Chief Executive Officer', 'Chief Operating Officer'])->where('is_active', true)->whereNull('archived_at'))->where('account_status', 'active')->pluck('id')->all()));
            }
            foreach ($users ?: [null] as $userId) {
                event(new WorkflowSynchronized((string) $record->uuid, $record->assigned_department_id, $userId,
                    $event, $record instanceof Lead ? $record->stage : $record->opportunity_stage, now()->toIso8601String()));
            }
        });
    }

    public static function document(Document $doc, string $event): void
    {
        if (in_array($doc->subject_type, ['lead', Lead::class], true)) {
            $lead = Lead::query()->find($doc->subject_id);
            if ($lead) {
                self::queue($lead, $event);
                $app = LoanApplication::query()->whereKey($lead->converted_opportunity_id)->where('lead_id', $lead->id)->first();
                if ($app) {
                    self::queue($app, $event);
                }
            }
        } elseif (in_array($doc->subject_type, ['loan_application', LoanApplication::class], true)) {
            $app = LoanApplication::query()->find($doc->subject_id);
            if ($app) {
                self::queue($app, $event);
            }
        }
    }
}
