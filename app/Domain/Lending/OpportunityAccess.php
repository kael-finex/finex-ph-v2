<?php

namespace App\Domain\Lending;

use App\Models\LoanApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class OpportunityAccess
{
    public static function limited(User $user): bool
    {
        return $user->hasAnyRole(['Human Resources', 'Credit Investigator'])
            && ! $user->hasAnyRole(['Chief Executive Officer', 'Chief Operating Officer', 'Credit Assessment Department']);
    }

    public static function scope(Builder $query, User $user): Builder
    {
        if (! $user->isOperational() || ! $user->can('loan-applications.view') || $user->hasRole('Developer')) {
            return $query->whereRaw('1 = 0');
        }
        if ($user->hasAnyRole(['Chief Executive Officer', 'Chief Operating Officer', 'Credit Assessment Department', 'Sales Manager'])) {
            return $query;
        }
        if ($user->hasRole('Credit Investigator')) {
            $query->whereHas('investigations', fn ($q) => $q->where('assigned_investigator_id', $user->id));
        }
        if ($user->hasRole('Human Resources')) {
            $query->where(fn ($q) => $q->where('opportunity_stage', 'awaiting_insurance')->orWhereHas('insuranceRecords', fn ($q) => $q->where('assigned_to', $user->id)));
        }
        if ($user->hasRole('Client Relations Officer')) {
            $query->where('assigned_cro_id', $user->id);
        }
        if (! $user->hasAnyRole(['Credit Investigator', 'Human Resources', 'Client Relations Officer'])) {
            $query->whereRaw('1 = 0');
        }

        return $query;
    }

    public static function projectRecord(LoanApplication $record, User $user): LoanApplication
    {
        if (self::limited($user)) {
            $record->setVisible(['id', 'uuid', 'application_no', 'opportunity_stage', 'status', 'version_lock', 'priority', 'primaryClient']);
        }

        return $record;
    }

    public static function projectDetail(array $props, LoanApplication $record, User $user): array
    {
        $props['opportunity'] = self::projectRecord($record, $user);
        if (! self::limited($user)) {
            return $props;
        }
        $keep = ['opportunity', 'stages', 'capabilities', 'documents', 'checklist', 'investigations', 'externalCiReports', 'insuranceRecords', 'pioneerDeclarations'];
        foreach ($props as $key => $value) {
            if (! in_array($key, $keep, true)) {
                $props[$key] = in_array($key, ['kycProfile', 'loanAccount'], true) ? null : [];
            }
        }
        // Progress from unrelated financial/document categories is never serialized.
        $props['progress'] = ['mandatory_total' => 0, 'mandatory_completed' => 0, 'missing_items' => [], 'pct' => 0, 'time_in_stage_hours' => 0];
        $props['checklistGroupSummary'] = [];

        return $props;
    }
}
