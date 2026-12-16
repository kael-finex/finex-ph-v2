<?php

namespace App\Http\Controllers\Lending;

use App\Domain\Audit\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\CreditApprovalMemo;
use App\Models\ExternalCiReport;
use App\Models\InsuranceRecord;
use App\Models\LargeTransactionReport;
use App\Models\LoanApplication;
use App\Models\LoanApplicationKycProfile;
use App\Models\LoanCalculation;
use App\Models\PioneerInsuranceDeclaration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OriginationExtendedController extends Controller
{
    public function formsIndex(Request $request, LoanApplication $loanApplication): Response
    {
        abort_unless($request->user()?->can('loan-applications.view'), 403);

        $loanApplication->load(['client:id,client_code,display_name,client_type']);

        return Inertia::render('lending/applications/forms', [
            'application' => $loanApplication,
            'kycProfile' => LoanApplicationKycProfile::query()->where('loan_application_id', $loanApplication->id)->first(),
            'externalCiReports' => ExternalCiReport::query()->where('loan_application_id', $loanApplication->id)->latest()->get(),
            'ltrReports' => LargeTransactionReport::query()->where('loan_application_id', $loanApplication->id)->latest()->get(),
            'creditMemos' => CreditApprovalMemo::query()->where('loan_application_id', $loanApplication->id)->latest()->get(),
            'pioneerDeclarations' => PioneerInsuranceDeclaration::query()->where('loan_application_id', $loanApplication->id)->latest()->get(),
            'latestCalculation' => LoanCalculation::query()->where('loan_application_id', $loanApplication->id)->latest()->first(),
        ]);
    }

    public function saveKycProfile(Request $request, LoanApplication $loanApplication, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()?->can('loan-applications.update') || $request->user()?->can('loan-applications.create'), 403);

        $validated = $request->validate([
            'use_of_proceeds' => ['nullable', 'array'],
            'business_profile' => ['nullable', 'array'],
            'owners_officers' => ['nullable', 'array'],
            'bank_accounts' => ['nullable', 'array'],
            'existing_debts' => ['nullable', 'array'],
            'primary_signatory' => ['nullable', 'array'],
            'secondary_signatory' => ['nullable', 'array'],
            'aml_background_declarations' => ['nullable', 'array'],
            'consents' => ['nullable', 'array'],
            'sureties' => ['nullable', 'array'],
        ]);

        $profile = LoanApplicationKycProfile::query()->updateOrCreate(
            ['loan_application_id' => $loanApplication->id],
            $validated,
        );

        $auditLogger->log('kyc_profile.saved', LoanApplicationKycProfile::class, $profile->id, null, ['form_version' => $profile->form_version], $request->user());

        return back()->with('status', '4-page Loan Application & KYC profile saved.');
    }

    public function storeExternalCi(Request $request, LoanApplication $loanApplication, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()?->can('credit-investigations.manage'), 403);

        $validated = $request->validate([
            'report_type' => ['required', 'in:business_validation,residence_validation,bplo_verification,barangay_business,barangay_residence'],
            'visit_date' => ['nullable', 'date'],
            'report_date' => ['nullable', 'date'],
            'form_data' => ['nullable', 'array'],
            'red_flags' => ['nullable', 'array'],
            'recommendation' => ['nullable', 'string', 'max:2000'],
            'review_status' => ['nullable', 'in:draft,submitted,returned,approved'],
        ]);

        $report = ExternalCiReport::query()->create([
            'loan_application_id' => $loanApplication->id,
            'investigator_id' => $request->user()->id,
            ...$validated,
        ]);

        $auditLogger->log('external_ci_report.saved', ExternalCiReport::class, $report->id, null, ['report_type' => $report->report_type], $request->user());

        return back()->with('status', 'External CI validation report recorded.');
    }

    public function storeLtr(Request $request, LoanApplication $loanApplication, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()?->can('financial-assessments.manage'), 403);

        $validated = $request->validate([
            'source_type' => ['required', 'in:ai_draft,analyst'],
            'period_start' => ['nullable', 'date'],
            'period_end' => ['nullable', 'date'],
            'accounts_summary' => ['nullable', 'array'],
            'monthly_metrics' => ['nullable', 'array'],
            'debt_estimates' => ['nullable', 'array'],
            'issues_clarifications' => ['nullable', 'array'],
        ]);

        $nextVersion = ((int) LargeTransactionReport::query()->where('loan_application_id', $loanApplication->id)->max('version_no')) + 1;

        $ltr = LargeTransactionReport::query()->create([
            'loan_application_id' => $loanApplication->id,
            'version_no' => $nextVersion,
            'analyst_id' => $request->user()->id,
            // Store unknown sustainability scores as explicit pending, never fabricated formulas
            'debt_sustainability' => [
                'debt_to_sales_ratio' => 'Pending',
                'debt_sustainability_score' => 'Pending',
                'est_annualized_interest_expense' => 'Pending',
            ],
            ...$validated,
        ]);

        $auditLogger->log('ltr.created', LargeTransactionReport::class, $ltr->id, null, ['version_no' => $nextVersion, 'source_type' => $ltr->source_type], $request->user());

        return back()->with('status', "Large Transaction Report v{$nextVersion} saved.");
    }

    public function storeCreditMemo(Request $request, LoanApplication $loanApplication, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()?->can('financial-assessments.manage') || $request->user()?->can('credit-committee.decide'), 403);

        $validated = $request->validate([
            'existing_exposure' => ['nullable', 'numeric', 'min:0'],
            'proposed_exposure' => ['required', 'numeric', 'min:0'],
            'proposed_limit' => ['nullable', 'numeric', 'min:0'],
            'credit_recommendation' => ['nullable', 'string', 'max:4000'],
            'recommended_action' => ['nullable', 'string', 'max:60'],
            'recommended_amount' => ['nullable', 'numeric', 'min:0'],
            'recommended_tenor_months' => ['nullable', 'integer', 'min:1'],
            'recommended_rate_percent' => ['nullable', 'numeric', 'min:0'],
        ]);

        $existing = (float) ($validated['existing_exposure'] ?? 0);
        $proposed = (float) $validated['proposed_exposure'];
        $limit = isset($validated['proposed_limit']) ? (float) $validated['proposed_limit'] : null;

        $memo = CreditApprovalMemo::query()->create([
            'loan_application_id' => $loanApplication->id,
            'memo_date' => now()->toDateString(),
            'existing_exposure' => $existing,
            'proposed_exposure' => $proposed,
            'proposed_limit' => $limit,
            'headroom_after' => $limit !== null ? max(0, $limit - ($existing + $proposed)) : null,
            'excess_exposure' => $limit !== null ? max(0, ($existing + $proposed) - $limit) : 0,
            'credit_recommendation' => $validated['credit_recommendation'] ?? null,
            'recommended_action' => $validated['recommended_action'] ?? null,
            'recommended_amount' => $validated['recommended_amount'] ?? null,
            'recommended_tenor_months' => $validated['recommended_tenor_months'] ?? null,
            'recommended_rate_percent' => $validated['recommended_rate_percent'] ?? null,
            'prepared_by' => $request->user()->id,
        ]);

        $auditLogger->log('credit_approval_memo.created', CreditApprovalMemo::class, $memo->id, null, ['proposed_exposure' => $memo->proposed_exposure], $request->user());

        return back()->with('status', 'Credit Approval Memo saved.');
    }

    public function storePioneerInsurance(Request $request, LoanApplication $loanApplication, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()?->can('insurance.manage') || $request->user()?->can('compliance-screenings.manage'), 403);

        $validated = $request->validate([
            'insured_person_name' => ['required', 'string', 'max:255'],
            'loan_amount' => ['required', 'numeric', 'min:0'],
            'loan_term_months' => ['required', 'integer', 'min:1'],
            'health_responses' => ['nullable', 'array'],
            'pep_responses' => ['nullable', 'array'],
            'signed_date' => ['nullable', 'date'],
        ]);

        $insRecord = InsuranceRecord::query()->firstOrCreate(
            ['loan_application_id' => $loanApplication->id, 'provider_or_broker' => 'Pioneer Life Inc.'],
            ['status' => 'pending_check', 'assigned_to' => $request->user()->id],
        );

        $decl = PioneerInsuranceDeclaration::query()->create([
            'insurance_record_id' => $insRecord->id,
            'loan_application_id' => $loanApplication->id,
            'insured_person_name' => $validated['insured_person_name'],
            'loan_amount' => $validated['loan_amount'],
            'loan_term_months' => $validated['loan_term_months'],
            'health_responses' => $validated['health_responses'] ?? [],
            'pep_responses' => $validated['pep_responses'] ?? [],
            'signed_date' => $validated['signed_date'] ?? null,
        ]);

        // Never log health_responses in audit payload
        $auditLogger->log('pioneer_insurance_declaration.saved', PioneerInsuranceDeclaration::class, $decl->id, null, ['loan_application_id' => $loanApplication->id], $request->user());

        return back()->with('status', 'Pioneer insurance & health declaration saved.');
    }
}
