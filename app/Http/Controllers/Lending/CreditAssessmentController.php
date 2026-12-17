<?php

namespace App\Http\Controllers\Lending;

use App\Domain\Documents\PrivateDocumentService;
use App\Domain\Lending\CreditAssessmentDomainService;
use App\Domain\Lending\IndustryChecklistService;
use App\Domain\Lending\InvestigationSchedulingService;
use App\Http\Controllers\Controller;
use App\Models\ApplicationChecklistItem;
use App\Models\CreditInvestigation;
use App\Models\DepartmentHandoff;
use App\Models\DocumentType;
use App\Models\LoanApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class CreditAssessmentController extends Controller
{
    public function dashboard(Request $request): Response
    {
        abort_unless($request->user()?->can('dashboards.credit-assessment'), 403);

        $user = $request->user();

        $byPhase = LoanApplication::query()
            ->selectRaw('current_phase_code, COUNT(*) as total')
            ->groupBy('current_phase_code')
            ->pluck('total', 'current_phase_code');

        $byStatus = LoanApplication::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $recent = LoanApplication::query()
            ->with(['primaryClient:id,client_code,display_name', 'assignedCro:id,name', 'assignedCad:id,name'])
            ->latest('updated_at')
            ->limit(10)
            ->get();

        return Inertia::render('lending/dashboard', [
            'summary' => [
                'total' => LoanApplication::query()->count(),
                'my_assigned' => LoanApplication::query()->where('assigned_cro_id', $user->id)->orWhere('assigned_cad_id', $user->id)->count(),
                'endorsed' => LoanApplication::query()->where('status', 'endorsed')->count(),
                'returned' => LoanApplication::query()->where('status', 'returned')->count(),
                'pending_handoffs' => DepartmentHandoff::query()->where('status', 'pending')->count(),
            ],
            'byPhase' => $byPhase,
            'byStatus' => $byStatus,
            'recentApplications' => $recent,
        ]);
    }

    public function storeVerification(Request $request, LoanApplication $loanApplication, CreditAssessmentDomainService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('credit-verifications.manage'), 403);

        $validated = $request->validate([
            'provider' => ['required', 'in:CRIF,CIC,NFIS,BAP,LoanDex,Bank,eKYC,Other'],
            'reference_no' => ['nullable', 'string', 'max:80'],
            'status' => ['required', 'in:pending,in_progress,completed,flagged'],
            'findings' => ['nullable', 'string', 'max:2000'],
            'reviewer_comments' => ['nullable', 'string', 'max:1000'],
        ]);

        $service->addVerification($loanApplication, $validated, $request->user());

        return back()->with('status', 'Credit verification record saved.');
    }

    public function reviewChecklistItem(
        Request $request,
        LoanApplication $loanApplication,
        ApplicationChecklistItem $checklistItem,
        IndustryChecklistService $service,
    ): RedirectResponse {
        abort_unless(
            $request->user()?->can('documents.review')
                || $request->user()?->can('documents.reject')
                || $request->user()?->can('loan-applications.intake'),
            403,
        );

        $validated = $request->validate([
            'status' => ['required', 'in:verified,rejected,resubmission_required,not_applicable'],
            'reason' => ['nullable', 'string', 'max:2000'],
            'issued_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:issued_at'],
        ]);

        try {
            $service->reviewApplicationChecklistItem(
                application: $loanApplication,
                item: $checklistItem,
                status: $validated['status'],
                reason: $validated['reason'] ?? null,
                issuedAt: $validated['issued_at'] ?? null,
                expiresAt: $validated['expires_at'] ?? null,
                actor: $request->user(),
            );

            return back()->with('status', 'Application requirement review saved.');
        } catch (Throwable $e) {
            return back()->withErrors(['checklist' => $e->getMessage()]);
        }
    }

    public function storeInvestigation(Request $request, LoanApplication $loanApplication, CreditAssessmentDomainService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('credit-investigations.manage'), 403);

        $validated = $request->validate([
            'investigation_type' => ['required', 'in:internal,external_business,external_residence,virtual'],
            'visit_type' => ['required', 'in:onsite,virtual,desk'],
            'location_summary' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:scheduled,in_progress,submitted,reviewed'],
            'findings' => ['nullable', 'string', 'max:2000'],
            'bplo_barangay_verified' => ['nullable', 'boolean'],
        ]);

        $service->addInvestigation($loanApplication, $validated, $request->user());

        return back()->with('status', 'Credit investigation record saved.');
    }

    public function storeFinancialAssessment(Request $request, LoanApplication $loanApplication, CreditAssessmentDomainService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('financial-assessments.manage'), 403);

        $validated = $request->validate([
            'gross_income' => ['nullable', 'numeric', 'min:0'],
            'operating_expenses' => ['nullable', 'numeric', 'min:0'],
            'existing_debt_service' => ['nullable', 'numeric', 'min:0'],
            'net_cash_flow' => ['nullable', 'numeric'],
            'calculation_formula_ref' => ['nullable', 'string', 'max:255'],
            'bank_statement_summary' => ['nullable', 'string', 'max:2000'],
            'existing_borrowing_summary' => ['nullable', 'string', 'max:2000'],
            'analyst_findings' => ['nullable', 'string', 'max:2000'],
            'recommendation' => ['nullable', 'string', 'max:1000'],
        ]);

        $service->addFinancialAssessment($loanApplication, $validated, $request->user());

        return back()->with('status', 'Financial assessment version recorded.');
    }

    public function storeComplianceScreening(Request $request, LoanApplication $loanApplication, CreditAssessmentDomainService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('compliance-screenings.manage'), 403);

        $validated = $request->validate([
            'screening_type' => ['required', 'in:kyc,aml,pep,sanctions,adverse_media,court_filing'],
            'status' => ['required', 'in:pending,clear,potential_match,escalated,certified'],
            'aml_status' => ['nullable', 'in:pending,cleared,on_hold'],
            'findings' => ['nullable', 'string', 'max:2000'],
            'escalation_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($validated['status'] === 'certified' && ! $request->user()?->can('compliance-screenings.certify')) {
            abort(403, 'Compliance certification requires compliance-screenings.certify permission.');
        }

        $service->addComplianceScreening($loanApplication, $validated, $request->user());

        return back()->with('status', 'Compliance screening record saved.');
    }

    public function recordCommitteeDecision(Request $request, LoanApplication $loanApplication, CreditAssessmentDomainService $service): RedirectResponse
    {
        abort_unless(
            $request->user()?->can('credit-committee.decide')
                && $request->user()->hasAnyRole(['Chief Executive Officer', 'Chief Operating Officer']),
            403,
        );

        $validated = $request->validate([
            'meeting_date' => ['nullable', 'date'],
            'cutoff_met' => ['nullable', 'boolean'],
            'decision' => ['required', 'in:approved,conditionally_approved,returned,deferred,rejected'],
            'conditions' => ['nullable', 'string', 'max:2000'],
            'decision_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $service->recordCommitteeDecision($loanApplication, $validated, $request->user());

            return back()->with('status', 'Credit committee decision recorded.');
        } catch (Throwable $e) {
            return back()->withErrors(['committee' => $e->getMessage()]);
        }
    }

    public function storeInsurance(Request $request, LoanApplication $loanApplication, CreditAssessmentDomainService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('insurance.manage'), 403);

        $validated = $request->validate([
            'provider_or_broker' => ['required', 'string', 'max:255'],
            'application_reference' => ['nullable', 'string', 'max:80'],
            'quotation_reference' => ['nullable', 'string', 'max:80'],
            'quotation_amount' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', 'in:pending_check,broker_preapproved,quoted,policy_confirmed'],
            'policy_number' => ['nullable', 'string', 'max:80'],
            'expiry_date' => ['nullable', 'date'],
        ]);

        $service->addInsuranceRecord($loanApplication, $validated, $request->user());

        return back()->with('status', 'Insurance coordination record saved.');
    }

    public function updateDocumentation(Request $request, LoanApplication $loanApplication, CreditAssessmentDomainService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('loan-documentation.manage'), 403);

        $validated = $request->validate([
            'lcps_reference' => ['nullable', 'string', 'max:80'],
            'tila_reference' => ['nullable', 'string', 'max:80'],
            'noa_reference' => ['nullable', 'string', 'max:80'],
            'client_approval_status' => ['nullable', 'in:pending,email_sent,client_approved,declined'],
            'signing_status' => ['nullable', 'in:pending,scheduled,signed'],
            'pdc_collection_status' => ['nullable', 'in:pending,collected,encoded'],
            'notarization_status' => ['nullable', 'in:pending,notarized,uploaded'],
            'physical_custody_location' => ['nullable', 'string', 'max:255'],
            'amla_cic_reported' => ['nullable', 'boolean'],
            'dst_reported' => ['nullable', 'boolean'],
            'phase6_handoff_ready' => ['nullable', 'boolean'],
            'contract_file' => ['nullable', 'file', 'max:10240'],
            'contract_stage' => ['nullable', 'in:draft_contract,signed_contract'],
        ]);

        if ($request->hasFile('contract_file')) {
            $docType = DocumentType::query()->where('code', 'DOC-0006')->first()
                ?? DocumentType::query()->firstOrCreate(
                    ['code' => 'DOC-0006'],
                    [
                        'name' => 'Contract & Documentation',
                        'category' => 'contract',
                        'allowed_mimes' => 'application/pdf,image/jpeg,image/png,text/plain',
                        'max_size_kb' => 10240,
                        'is_active' => true,
                    ],
                );
            $label = ($validated['contract_stage'] ?? 'draft_contract') === 'signed_contract'
                ? 'Signed Loan Contract'
                : 'Draft Loan Contract';

            app(PrivateDocumentService::class)->upload(
                file: $request->file('contract_file'),
                docType: $docType,
                subjectType: LoanApplication::class,
                subjectId: $loanApplication->id,
                instance: $loanApplication->workflowInstance,
                title: $label,
                actor: $request->user(),
                recordUuid: $loanApplication->uuid,
                requirementUuid: $validated['contract_stage'] ?? 'draft_contract',
            );
        }

        unset($validated['contract_file'], $validated['contract_stage']);
        $service->updateDocumentation($loanApplication, $validated, $request->user());

        return back()->with('status', 'Loan documentation status updated.');
    }

    public function acknowledgeHandoff(Request $request, DepartmentHandoff $handoff, CreditAssessmentDomainService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('handoffs.acknowledge'), 403);

        $service->acknowledgeHandoff($handoff, $request->user());

        return back()->with('status', 'Department handoff acknowledged.');
    }

    public function scheduleInvestigation(
        Request $request,
        LoanApplication $loanApplication,
        InvestigationSchedulingService $service,
    ): RedirectResponse {
        $validated = $request->validate([
            'assigned_investigator_id' => ['required', 'integer', 'exists:users,id'],
            'scheduled_date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'end_time' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'visit_type' => ['required', 'in:business,residence'],
            'investigation_type' => ['nullable', 'in:internal,external'],
            'location' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $service->scheduleAppointment($loanApplication, $validated, $request->user());
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Investigation appointment scheduled.');
    }

    public function rescheduleInvestigation(
        Request $request,
        CreditInvestigation $investigation,
        InvestigationSchedulingService $service,
    ): RedirectResponse {
        $validated = $request->validate([
            'assigned_investigator_id' => ['nullable', 'integer', 'exists:users,id'],
            'scheduled_date' => ['required', 'date'],
            'start_time' => ['required', 'string', 'max:10'],
            'end_time' => ['required', 'string', 'max:10'],
            'visit_type' => ['nullable', 'in:business,residence'],
            'location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $service->rescheduleAppointment($investigation, $validated, $request->user());
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Investigation appointment rescheduled.');
    }

    public function cancelInvestigation(
        Request $request,
        CreditInvestigation $investigation,
        InvestigationSchedulingService $service,
    ): RedirectResponse {
        $validated = $request->validate([
            'cancellation_reason' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $service->cancelAppointment($investigation, $validated['cancellation_reason'], $request->user());
        } catch (\LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Investigation appointment cancelled.');
    }

    public function completeInvestigation(
        Request $request,
        CreditInvestigation $investigation,
        InvestigationSchedulingService $service,
    ): RedirectResponse {
        $validated = $request->validate([
            'findings' => ['nullable', 'string', 'max:3000'],
            'bplo_barangay_verified' => ['nullable', 'boolean'],
            'file' => ['nullable', 'file', 'max:10240'],
            'report_file' => ['required_without:file', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png'],
            'photos' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png'],
            'barangay_verification' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png'],
            'business_permit_office_verification' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png'],
            'verification_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $validated['report_file'] = $request->file('report_file') ?? $request->file('file');

        try {
            $service->completeInvestigation($investigation, $validated, $request->file('file'), $request->user());
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Investigation marked completed.');
    }

    public function verifyInvestigation(
        Request $request,
        CreditInvestigation $investigation,
        InvestigationSchedulingService $service,
    ): RedirectResponse {
        abort_unless($request->user()?->hasRole('Credit Assessment Department'), 403);

        $validated = $request->validate([
            'status' => ['required', 'in:verified,rejected'],
            'verification_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $service->verifyInvestigation($investigation, $validated['status'], $validated['verification_notes'] ?? null, $request->user());
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Site visit report verification saved.');
    }
}
