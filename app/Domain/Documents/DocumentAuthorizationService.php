<?php

namespace App\Domain\Documents;

use App\Domain\Workflow\SubjectRegistry;
use App\Models\Client;
use App\Models\Document;
use App\Models\Lead;
use App\Models\LoanApplication;
use App\Models\User;
use App\Models\WorkflowInstance;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class DocumentAuthorizationService
{
    public function authorizeSubject(User $user, string $subjectType, int $subjectId): void
    {
        $resolvedClass = class_exists($subjectType) ? $subjectType : SubjectRegistry::resolve($subjectType);

        if ($resolvedClass === Lead::class) {
            $lead = Lead::query()->findOrFail($subjectId);
            abort_unless($user->can('crm.view'), 403);
            if ($this->isRestrictedLeadUser($user)) {
                abort_unless((int) $lead->assigned_cro_id === (int) $user->id, 403, 'You may only access Leads assigned to you.');
            }

            return;
        }

        if ($resolvedClass === LoanApplication::class) {
            $app = LoanApplication::query()->findOrFail($subjectId);
            Gate::forUser($user)->authorize('view', $app);

            return;
        }

        if ($resolvedClass === Client::class) {
            abort_unless($user->can('clients.view') || $user->can('crm.view'), 403);

            return;
        }

        if ($resolvedClass === WorkflowInstance::class) {
            $instance = WorkflowInstance::query()->findOrFail($subjectId);
            if ($instance->subject_type && $instance->subject_id && $instance->subject_type !== 'workflow_instance') {
                $this->authorizeSubject($user, $instance->subject_type, (int) $instance->subject_id);

                return;
            }
            abort_unless(
                $user->hasAnyRole(['Developer', 'Chief Executive Officer', 'Chief Operating Officer', 'Credit Assessment Department']),
                403,
            );

            return;
        }

        abort_unless($user->hasRole('Developer'), 403);
    }

    public function authorizeDocument(User $user, Document $document): void
    {
        if ($user->hasRole('Developer')) {
            return;
        }

        if ($document->subject_type && $document->subject_id) {
            $this->authorizeSubject($user, $document->subject_type, (int) $document->subject_id);

            return;
        }

        if ($document->workflow_instance_id && $document->workflowInstance) {
            $instance = $document->workflowInstance;
            $this->authorizeSubject($user, $instance->subject_type, (int) $instance->subject_id);

            return;
        }

        abort(403, 'Document lacks an authorized canonical subject.');
    }

    /**
     * Scope Document queries to records the user is authorized to view.
     *
     * @param  Builder<Document>  $query
     * @return Builder<Document>
     */
    public function scopeDocumentsQuery(Builder $query, User $user): Builder
    {
        if ($user->hasAnyRole(['Developer', 'Chief Executive Officer', 'Chief Operating Officer', 'Credit Assessment Department', 'Sales Manager'])) {
            return $query;
        }

        if ($user->hasRole('Credit Investigator')) {
            $appIds = LoanApplication::query()
                ->whereHas('investigations', fn ($q) => $q->where('assigned_investigator_id', $user->id))
                ->pluck('id');

            return $query->whereIn('subject_type', [LoanApplication::class, 'loan_application'])
                ->whereIn('subject_id', $appIds);
        }

        if ($user->hasRole('Human Resources')) {
            $appIds = LoanApplication::query()
                ->where(fn ($q) => $q
                    ->whereIn('opportunity_stage', ['processing_insurance', 'awaiting_insurance'])
                    ->orWhereHas('insuranceRecords', fn ($iq) => $iq->where('assigned_to', $user->id)))
                ->pluck('id');

            return $query->whereIn('subject_type', [LoanApplication::class, 'loan_application'])
                ->whereIn('subject_id', $appIds);
        }

        if ($user->hasRole('Client Relations Officer')) {
            $leadIds = Lead::query()->where('assigned_cro_id', $user->id)->pluck('id');
            $appIds = LoanApplication::query()->where('assigned_cro_id', $user->id)->pluck('id');

            return $query->where(fn ($q) => $q
                ->where(fn ($lq) => $lq->whereIn('subject_type', [Lead::class, 'lead'])->whereIn('subject_id', $leadIds))
                ->orWhere(fn ($aq) => $aq->whereIn('subject_type', [LoanApplication::class, 'loan_application'])->whereIn('subject_id', $appIds)));
        }

        if ($this->isRestrictedLeadUser($user)) {
            $leadIds = Lead::query()->where('assigned_cro_id', $user->id)->pluck('id');

            return $query->whereIn('subject_type', [Lead::class, 'lead'])
                ->whereIn('subject_id', $leadIds);
        }

        return $query->whereRaw('1 = 0');
    }

    private function isRestrictedLeadUser(User $user): bool
    {
        return $user->hasAnyRole(['User', 'Client Relations Officer'])
            && ! $user->hasAnyRole([
                'Sales Manager',
                'Chief Executive Officer',
                'Chief Operating Officer',
                'Developer',
            ]);
    }
}
