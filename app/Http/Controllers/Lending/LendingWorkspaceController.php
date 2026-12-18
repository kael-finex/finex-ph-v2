<?php

namespace App\Http\Controllers\Lending;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\LoanApplication;
use App\Models\LoanCalculation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LendingWorkspaceController extends Controller
{
    public function contracts(Request $request): Response
    {
        abort_unless($request->user()?->can('loan-documentation.view'), 403);

        $search = trim((string) $request->query('search', ''));
        $signingStatus = trim((string) $request->query('signing_status', ''));

        $query = $this->scopedApplications($request->user())
            ->whereIn('opportunity_stage', ['processing_contract', 'contracted'])
            ->whereNull('disbursed_outcome')
            ->with([
                'primaryClient:id,client_code,display_name',
                'assignedCad:id,name',
                'documentation',
                'creditMemos:id,loan_application_id,recommended_amount,recommended_tenor_months,status',
                'documents' => fn ($q) => $q->with(['versions.uploader:id,name', 'documentType:id,code,name,category'])->latest('updated_at'),
            ]);

        if ($search !== '') {
            $query->where(fn ($q) => $q
                ->where('application_no', 'like', "%{$search}%")
                ->orWhereHas('primaryClient', fn ($c) => $c->where('display_name', 'like', "%{$search}%")));
        }

        if ($signingStatus !== '') {
            $query->whereHas('documentation', fn ($dq) => $dq->where('signing_status', $signingStatus));
        }

        $applications = $query->latest('updated_at')->paginate(20)->withQueryString();
        $appIds = $applications->getCollection()->pluck('id')->all();

        $recentHistory = $appIds
            ? AuditLog::query()
                ->with('actor:id,name')
                ->whereIn('resource_type', [LoanApplication::class, 'loan_application'])
                ->whereIn('resource_id', $appIds)
                ->latest('created_at')
                ->limit(25)
                ->get()
            : collect();

        $applications->getCollection()->transform(function (LoanApplication $app) {
            $doc = $app->documentation;
            $hasContractDoc = $app->documents->contains(fn (Document $d) => str_contains(strtolower((string) ($d->documentType?->category ?? $d->title)), 'contract'))
                || (bool) $doc?->signed_contract_document_id;
            $hasSignatureEvidence = (bool) $doc?->signed_contract_document_id && $doc?->signing_status === 'signed';
            $prerequisites = [];
            if (! $doc) {
                $prerequisites[] = 'Contract preparation record missing';
            }
            if (! $hasContractDoc) {
                $prerequisites[] = 'Signed contract document not uploaded';
            }
            if ($doc?->client_approval_status !== 'client_approved') {
                $prerequisites[] = 'Client confirmation pending';
            }
            if (! $hasSignatureEvidence) {
                $prerequisites[] = 'Signature evidence incomplete';
            }

            $app->setAttribute('contract_readiness', [
                'has_contract_doc' => $hasContractDoc,
                'has_signature_evidence' => $hasSignatureEvidence,
                'prerequisites' => $prerequisites,
                'is_ready' => count($prerequisites) === 0,
            ]);

            return $app;
        });

        return Inertia::render('lending/contracts', [
            'applications' => $applications,
            'history' => $recentHistory,
            'filters' => ['search' => $search, 'signing_status' => $signingStatus],
            'canManage' => $request->user()?->can('loan-documentation.manage') ?? false,
        ]);
    }

    public function insurance(Request $request): Response
    {
        abort_unless($request->user()?->can('insurance.view'), 403);

        $search = trim((string) $request->query('search', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $user = $request->user();
        $isHrOnly = $user->hasRole('Human Resources')
            && ! $user->hasAnyRole(['Developer', 'Chief Executive Officer', 'Chief Operating Officer', 'Credit Assessment Department']);

        $query = $this->scopedApplications($user)
            ->whereIn('opportunity_stage', ['processing_insurance', 'awaiting_insurance'])
            ->whereNull('disbursed_outcome')
            ->with([
                'primaryClient:id,client_code,display_name',
                'insuranceRecords.assignee:id,name',
                'pioneerDeclarations',
                'documents' => fn ($q) => $q->with(['versions.uploader:id,name', 'documentType:id,code,name,category'])
                    ->when($isHrOnly, fn ($dq) => $dq->whereHas('documentType', fn ($dt) => $dt->where('category', 'like', '%insurance%')))
                    ->latest('updated_at'),
            ]);

        if ($search !== '') {
            $query->where(fn ($q) => $q
                ->where('application_no', 'like', "%{$search}%")
                ->orWhereHas('primaryClient', fn ($c) => $c->where('display_name', 'like', "%{$search}%")));
        }

        if ($statusFilter !== '') {
            $query->whereHas('insuranceRecords', fn ($iq) => $iq->where('status', $statusFilter));
        }

        $applications = $query->latest('updated_at')->paginate(20)->withQueryString();

        $applications->getCollection()->transform(function (LoanApplication $app) {
            $latest = $app->insuranceRecords->sortByDesc('id')->first();
            $pending = [];
            if (! $latest) {
                $pending[] = 'Insurance application not yet created';
            } else {
                if (! $latest->policy_number) {
                    $pending[] = 'Policy / certificate number pending';
                }
                if ($latest->status !== 'issued') {
                    $pending[] = 'Policy issuance pending';
                }
            }

            $app->setAttribute('insurance_summary', [
                'latest_record' => $latest,
                'pending_actions' => $pending,
                'is_ready' => count($pending) === 0,
            ]);

            return $app;
        });

        return Inertia::render('lending/insurance', [
            'applications' => $applications,
            'filters' => ['search' => $search, 'status' => $statusFilter],
            'canManage' => $user->can('insurance.manage'),
            'isHrRestricted' => $isHrOnly,
        ]);
    }

    public function disbursement(Request $request): Response
    {
        abort_unless($request->user()?->can('disbursements.view'), 403);

        $search = trim((string) $request->query('search', ''));
        $outcome = trim((string) $request->query('outcome', 'pending'));

        $query = $this->scopedApplications($request->user())
            ->where(function (Builder $q) use ($outcome) {
                if ($outcome === 'disbursed') {
                    $q->whereNotNull('disbursed_outcome');
                } else {
                    $q->whereIn('opportunity_stage', ['disbursement', 'for_disbursement'])->whereNull('disbursed_outcome');
                }
            })
            ->with([
                'primaryClient:id,client_code,display_name',
                'assignedCad:id,name',
                'documentation',
                'insuranceRecords:id,loan_application_id,status,policy_number,provider_or_broker',
                'creditMemos:id,loan_application_id,recommended_amount,status',
                'committeeReviews:id,loan_application_id,decision,decided_at',
                'disbursements',
                'documents' => fn ($q) => $q->with(['versions.uploader:id,name', 'documentType:id,code,name,category'])->latest('updated_at'),
            ]);

        if ($search !== '') {
            $query->where(fn ($q) => $q
                ->where('application_no', 'like', "%{$search}%")
                ->orWhereHas('primaryClient', fn ($c) => $c->where('display_name', 'like', "%{$search}%")));
        }

        $applications = $query->latest('updated_at')->paginate(20)->withQueryString();
        $appIds = $applications->getCollection()->pluck('id')->all();

        $recentHistory = $appIds
            ? AuditLog::query()
                ->with('actor:id,name')
                ->whereIn('resource_type', [LoanApplication::class, 'loan_application'])
                ->whereIn('resource_id', $appIds)
                ->latest('created_at')
                ->limit(25)
                ->get()
            : collect();

        $applications->getCollection()->transform(function (LoanApplication $app) {
            $latestCalculation = LoanCalculation::query()
                ->where('loan_application_id', $app->id)
                ->latest('version_no')
                ->first();
            $contractReady = $app->documentation?->signing_status === 'signed'
                && $app->documentation?->client_approval_status === 'client_approved';
            $signatureEvidence = (bool) $app->documentation?->signed_contract_document_id;
            $insuranceReady = $app->insuranceRecords->contains(fn ($r) => $r->status === 'issued' && ! empty($r->policy_number));
            $approvalReady = $app->creditMemos->contains(fn ($m) => $m->status === 'approved')
                || $app->committeeReviews->contains(fn ($r) => $r->decision === 'approved');

            $missing = [];
            if (! $approvalReady) {
                $missing[] = 'Executive credit approval decision missing';
            }
            if (! $contractReady || ! $signatureEvidence) {
                $missing[] = 'Signed contract & signature evidence incomplete';
            }
            if (! $insuranceReady) {
                $missing[] = 'Issued insurance policy missing';
            }

            $latestDisb = $app->disbursements->sortByDesc('id')->first();
            $approvedAmount = $app->creditMemos->sortByDesc('id')->first()?->recommended_amount ?? $app->requested_amount;

            $app->setAttribute('disbursement_readiness', [
                'approved_amount' => $approvedAmount,
                'contract_ready' => $contractReady,
                'signature_evidence' => $signatureEvidence,
                'insurance_ready' => $insuranceReady,
                'approval_ready' => $approvalReady,
                'latest_disbursement' => $latestDisb,
                'latest_calculation' => $latestCalculation,
                'missing_prerequisites' => $missing,
                'is_ready' => count($missing) === 0,
            ]);

            return $app;
        });

        return Inertia::render('lending/disbursement', [
            'applications' => $applications,
            'history' => $recentHistory,
            'filters' => ['search' => $search, 'outcome' => $outcome],
            'canPrepare' => $request->user()?->can('disbursements.prepare') ?? false,
            'canApprove' => $request->user()?->can('disbursements.approve') ?? false,
            'canRelease' => $request->user()?->can('disbursements.release') ?? false,
        ]);
    }

    public function investigations(Request $request): Response
    {
        abort_unless($request->user()?->can('credit-investigations.view'), 403);

        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        $query = $this->scopedApplications($request->user())
            ->where(fn ($q) => $q
                ->whereIn('opportunity_stage', ['review', 'verification', 'for_schedule', 'scheduled', 'new'])
                ->orWhereHas('investigations'))
            ->whereNull('disbursed_outcome')
            ->with([
                'primaryClient:id,client_code,display_name',
                'assignedCro:id,name',
                'assignedCad:id,name',
                'investigations' => fn ($q) => $q->with('investigator:id,name')->latest('id'),
            ]);

        if ($search !== '') {
            $query->where(fn ($q) => $q
                ->where('application_no', 'like', "%{$search}%")
                ->orWhereHas('primaryClient', fn ($c) => $c->where('display_name', 'like', "%{$search}%")));
        }

        if ($status !== '') {
            $query->whereHas('investigations', fn ($iq) => $iq->where('appointment_status', $status)->orWhere('status', $status));
        }

        $applications = $query->latest('updated_at')->paginate(20)->withQueryString();

        return Inertia::render('lending/investigations', [
            'applications' => $applications,
            'filters' => ['search' => $search, 'status' => $status],
            'canManage' => $request->user()?->can('credit-investigations.manage') ?? false,
        ]);
    }

    private function scopedApplications(User $user): Builder
    {
        $query = LoanApplication::query();

        $hasGlobalScope = $user->hasAnyRole([
            'Developer',
            'Chief Executive Officer',
            'Chief Operating Officer',
            'Credit Assessment Department',
            'Sales Manager',
        ]);

        if (! $hasGlobalScope) {
            if ($user->hasRole('Human Resources')) {
                $query->where(fn ($q) => $q
                    ->whereIn('opportunity_stage', ['processing_insurance', 'awaiting_insurance'])
                    ->orWhereHas('insuranceRecords', fn ($iq) => $iq->where('assigned_to', $user->id)));
            } elseif ($user->hasRole('Credit Investigator')) {
                $query->whereHas('investigations', fn ($q) => $q->where('assigned_investigator_id', $user->id));
            } elseif ($user->hasRole('Client Relations Officer')) {
                $query->where('assigned_cro_id', $user->id);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        return $query;
    }
}
