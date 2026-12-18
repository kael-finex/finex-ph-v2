<?php

namespace App\Http\Controllers\Lending;

use App\Domain\LoanComputation\LoanComputationService;
use App\Domain\LoanServicing\LoanServicingService;
use App\Http\Controllers\Controller;
use App\Models\DisbursementRequest;
use App\Models\LoanAccount;
use App\Models\LoanApplication;
use App\Models\LoanCalculation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LoanServicingController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('servicing.view'), 403);

        $accounts = LoanAccount::query()
            ->with(['primaryClient:id,client_code,display_name'])
            ->latest('id')
            ->paginate(25);

        return Inertia::render('lending/servicing/index', [
            'accounts' => $accounts,
        ]);
    }

    public function show(Request $request, LoanAccount $loanAccount): Response
    {
        abort_unless($request->user()?->can('servicing.view'), 403);

        $loanAccount->load(['primaryClient', 'loanApplication', 'installments', 'paymentReceipts']);

        return Inertia::render('lending/servicing/show', [
            'account' => $loanAccount,
            'canRecordPayment' => $request->user()?->can('payments.record'),
        ]);
    }

    public function storeCalculation(Request $request, LoanApplication $loanApplication, LoanComputationService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('loan-computations.manage'), 403);

        $validated = $request->validate([
            'principal_amount' => ['required', 'numeric', 'min:1000'],
            'monthly_interest_rate' => ['required', 'numeric', 'min:0'],
            'tenor_months' => ['required', 'integer', 'min:1', 'max:120'],
            'payment_frequency' => ['required', 'in:semi_monthly,monthly'],
            'loan_date' => ['required', 'date'],
            'first_payment_date' => ['required', 'date', 'after:loan_date'],
        ]);

        $res = $service->computeSchedule(
            (string) $validated['principal_amount'],
            (string) $validated['monthly_interest_rate'],
            (int) $validated['tenor_months'],
            $validated['payment_frequency'],
            $validated['loan_date'],
            $validated['first_payment_date'],
        );

        $nextVersion = ((int) LoanCalculation::query()->where('loan_application_id', $loanApplication->id)->max('version_no')) + 1;

        LoanCalculation::query()->create([
            'loan_application_id' => $loanApplication->id,
            'version_no' => $nextVersion,
            ...$validated,
            'number_of_payments' => $res['number_of_payments'],
            'processing_fee' => $res['processing_fee'],
            'dst_amount' => $res['dst_amount'],
            'insurance_fee' => $res['insurance_fee'],
            'total_deductions' => $res['total_deductions'],
            'net_proceeds' => $res['net_proceeds'],
            'total_interest' => $res['total_interest'],
            'total_payable' => $res['total_payable'],
            'regular_installment' => $res['regular_installment'],
            'schedule_snapshot' => $res['schedule'],
            'config_status' => 'reconciliation_fixture',
            'created_by' => $request->user()->id,
        ]);

        return back()->with('status', "Loan calculation v{$nextVersion} generated.");
    }

    public function recordPayment(Request $request, LoanAccount $loanAccount, LoanServicingService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('payments.record'), 403);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_date' => ['required', 'date'],
            'payment_method' => ['required', 'in:cheque,bank_transfer,cash,other'],
            'idempotency_key' => ['required', 'string', 'max:80'],
            'reference_no' => ['nullable', 'string', 'max:120'],
        ]);

        $service->recordPayment(
            $loanAccount,
            (string) $validated['amount'],
            $validated['payment_date'],
            $validated['payment_method'],
            $validated['idempotency_key'],
            $validated['reference_no'] ?? null,
            $request->user(),
        );

        return back()->with('status', 'Payment posted.');
    }

    public function prepareDisbursement(
        Request $request,
        LoanApplication $loanApplication,
        LoanServicingService $service,
    ): RedirectResponse {
        abort_unless($request->user()?->can('disbursements.prepare'), 403);

        $validated = $request->validate([
            'loan_calculation_id' => ['required', 'integer', 'exists:loan_calculations,id'],
            'idempotency_key' => ['required', 'string', 'max:80'],
        ]);
        $calculation = LoanCalculation::query()
            ->whereKey($validated['loan_calculation_id'])
            ->where('loan_application_id', $loanApplication->id)
            ->firstOrFail();

        try {
            $service->prepareDisbursement($loanApplication, $calculation, $validated['idempotency_key'], $request->user());
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Disbursement request prepared for separate approval.');
    }

    public function approveDisbursement(Request $request, DisbursementRequest $disbursementRequest, LoanServicingService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('disbursements.approve'), 403);
        $service->approveDisbursement($disbursementRequest, $request->user());

        return back()->with('status', 'Disbursement request approved.');
    }

    public function releaseDisbursement(Request $request, DisbursementRequest $disbursementRequest, LoanServicingService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('disbursements.release'), 403);

        $validated = $request->validate([
            'loan_calculation_id' => ['required', 'integer', 'exists:loan_calculations,id'],
            'payment_reference' => ['required', 'string', 'max:120'],
        ]);
        $calculation = LoanCalculation::query()
            ->whereKey($validated['loan_calculation_id'])
            ->where('loan_application_id', $disbursementRequest->loan_application_id)
            ->firstOrFail();

        try {
            $service->releaseAndBookLoan($disbursementRequest, $calculation, $validated['payment_reference'], $request->user());
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Disbursement released and the canonical Loan record was booked.');
    }
}
