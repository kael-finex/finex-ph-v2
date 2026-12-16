<?php

namespace App\Domain\Documents;

use App\Domain\Lending\OpportunityAccess;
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
    public function authorizeSubject(User $user, string $subjectType, int $subjectId, int $depth = 0): void
    {
        abort_if($depth > 5 || ! $user->isOperational() || $user->hasRole('Developer'), 403);
        $resolvedClass = class_exists($subjectType) ? $subjectType : SubjectRegistry::resolve($subjectType);

        if ($resolvedClass === Lead::class) {
            $lead = Lead::query()->findOrFail($subjectId);
            abort_unless($user->can('crm.view'), 403);
            if ($this->isRestrictedLeadUser($user) || $user->hasRole('Client Relations Officer')) {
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
            Gate::forUser($user)->authorize('view', Client::query()->findOrFail($subjectId));

            return;
        }

        if ($resolvedClass === WorkflowInstance::class) {
            $instance = WorkflowInstance::query()->findOrFail($subjectId);
            if ($instance->subject_type && $instance->subject_id && $instance->subject_type !== 'workflow_instance') {
                $this->authorizeSubject($user, $instance->subject_type, (int) $instance->subject_id, $depth + 1);

                return;
            }
            abort_unless(
                $user->hasAnyRole(['Chief Executive Officer', 'Chief Operating Officer', 'Credit Assessment Department']),
                403,
            );

            return;
        }

        abort_unless($user->hasRole('Developer'), 403);
    }

    public function authorizeDocument(User $user, Document $document): void
    {
        abort_if(! $user->isOperational() || $user->hasRole('Developer'), 403);
        // List, metadata, history and content all use precisely the same predicate.
        abort_unless($this->scopeDocumentsQuery(Document::query(), $user)->whereKey($document->id)->exists(), 403);
    }

    public function scopeDocumentsQuery(Builder $query, User $user): Builder
    {
        if (! $user->isOperational() || $user->hasRole('Developer') || ! ($user->can('documents.view') || $user->can('crm.view'))) {
            return $query->whereRaw('1 = 0');
        }
        $apps = OpportunityAccess::scope(LoanApplication::query(), $user)->select('id');
        $leads = Lead::query()->whereRaw('1 = 0');
        if ($user->can('crm.view')) {
            $leads = Lead::query();
            if (! $user->hasRole('Sales Manager')) {
                $leads->where('assigned_cro_id', $user->id);
            }
        }
        $query->where(function ($q) use ($apps, $leads) {
            $q->where(fn ($q) => $q->whereIn('subject_type', [Lead::class, 'lead'])->whereIn('subject_id', (clone $leads)->select('id')))
                ->orWhere(fn ($q) => $q->whereIn('subject_type', [LoanApplication::class, 'loan_application'])->whereIn('subject_id', clone $apps))
                ->orWhere(function ($q) use ($apps) {
                    // Both sides of conversion plus the actual carried checklist link must agree.
                    $q->whereIn('subject_type', [Lead::class, 'lead'])
                        ->whereExists(function ($link) use ($apps) {
                            $link->selectRaw('1')->from('application_checklist_items as carried')
                                ->join('loan_applications as app', 'app.id', '=', 'carried.loan_application_id')
                                ->join('leads as origin', 'origin.id', '=', 'app.lead_id')
                                ->whereColumn('carried.document_id', 'documents.id')
                                ->whereColumn('app.lead_id', 'documents.subject_id')
                                ->whereColumn('origin.converted_opportunity_id', 'app.id')
                                ->whereIn('app.id', clone $apps);
                        });
                });
        });
        if (OpportunityAccess::limited($user)) {
            if ($user->hasRole('Human Resources')) {
                $query->where(fn ($q) => $q->whereIn('requirement_uuid', ['E06', 'insurance', 'policy'])->orWhereHas('documentType', fn ($q) => $q->where('category', 'insurance')));
            }
            if ($user->hasRole('Credit Investigator')) {
                $query->where(fn ($q) => $q->where('requirement_uuid', 'like', 'ci-report-%')->orWhereIn('requirement_uuid', ['E19', 'C17', 'C18', 'C19', 'C20', 'C21'])->orWhereHas('documentType', fn ($q) => $q->where('category', 'investigation')));
            }
        }

        return $query;
    }

    private function isRestrictedLeadUser(User $user): bool
    {
        return $user->hasRole('User') && ! $user->hasRole('Sales Manager');
    }
}
