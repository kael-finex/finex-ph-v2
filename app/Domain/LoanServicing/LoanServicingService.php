<?php

namespace App\Domain\LoanServicing;

use App\Domain\Accounting\LendingAccountingService;
use App\Domain\Audit\AuditLogger;
use App\Domain\LoanComputation\LoanComputationService;
use App\Models\DisbursementRequest;
use App\Models\LoanAccount;
use App\Models\LoanApplication;
use App\Models\LoanCalculation;
use App\Models\LoanInstallment;
use App\Models\PaymentReceipt;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;

class LoanServicingService
{
    public function __construct(
        private readonly LoanComputationService $computationService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function prepareDisbursement(
        LoanApplication $app,
        LoanCalculation $calculation,
        string $idempotencyKey,
        User $actor,
    ): DisbursementRequest {
        if (! in_array($app->status, ['approved', 'conditionally_approved', 'in_assessment'], true)) {
            throw new InvalidArgumentException("Loan application must be approved before disbursement preparation (status: {$app->status}).");
        }

        return DB::transaction(function () use ($app, $calculation, $idempotencyKey, $actor): DisbursementRequest {
            $existing = DisbursementRequest::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing;
            }

            $req = DisbursementRequest::query()->create([
                'loan_application_id' => $app->id,
                'idempotency_key' => $idempotencyKey,
                'gross_amount' => $calculation->principal_amount,
                'total_deductions' => $calculation->total_deductions,
                'net_proceeds' => $calculation->net_proceeds,
                'status' => 'pending_approval',
                'prepared_by' => $actor->id,
            ]);

            $this->auditLogger->log('disbursement_request.prepared', DisbursementRequest::class, $req->id, null, ['net_proceeds' => $req->net_proceeds], $actor);

            return $req;
        });
    }

    public function approveDisbursement(DisbursementRequest $request, User $actor): DisbursementRequest
    {
        if ($request->prepared_by === $actor->id) {
            throw new LogicException('Segregation of duties: preparer cannot approve their own disbursement request.');
        }

        return DB::transaction(function () use ($request, $actor): DisbursementRequest {
            /** @var DisbursementRequest $locked */
            $locked = DisbursementRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'pending_approval') {
                throw new InvalidArgumentException("Disbursement request is [{$locked->status}] and cannot be approved.");
            }

            $locked->update([
                'status' => 'approved',
                'approved_by' => $actor->id,
                'approved_at' => now(),
            ]);

            $this->auditLogger->log('disbursement_request.approved', DisbursementRequest::class, $locked->id, null, ['status' => 'approved'], $actor);

            return $locked->fresh();
        });
    }

    public function releaseAndBookLoan(
        DisbursementRequest $request,
        LoanCalculation $calculation,
        string $paymentReference,
        User $actor,
    ): LoanAccount {
        return DB::transaction(function () use ($request, $calculation, $paymentReference, $actor): LoanAccount {
            /** @var DisbursementRequest $lockedReq */
            $lockedReq = DisbursementRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();

            if ($lockedReq->status === 'released' && $lockedReq->loan_account_id !== null) {
                return LoanAccount::query()->findOrFail($lockedReq->loan_account_id);
            }

            if ($lockedReq->status !== 'approved') {
                throw new InvalidArgumentException('Disbursement must be approved before release and loan booking.');
            }

            $app = LoanApplication::query()->whereKey($lockedReq->loan_application_id)->lockForUpdate()->firstOrFail();
            $schedule = $calculation->schedule_snapshot ?? [];
            $maturityDate = count($schedule) > 0 ? $schedule[count($schedule) - 1]['due_date'] : null;

            $app->update([
                'disbursed_outcome' => 'disbursed',
                'opportunity_stage' => 'for_disbursement',
            ]);

            $account = LoanAccount::query()->create([
                'loan_application_id' => $app->id,
                'primary_client_id' => $app->primary_client_id,
                'principal_amount' => $calculation->principal_amount,
                'total_interest' => $calculation->total_interest,
                'total_payable' => $calculation->total_payable,
                'principal_outstanding' => $calculation->principal_amount,
                'interest_outstanding' => $calculation->total_interest,
                'total_receivable_outstanding' => $calculation->total_payable,
                'monthly_interest_rate' => $calculation->monthly_interest_rate,
                'tenor_months' => $calculation->tenor_months,
                'payment_frequency' => $calculation->payment_frequency,
                'loan_date' => $calculation->loan_date,
                'first_payment_date' => $calculation->first_payment_date,
                'maturity_date' => $maturityDate,
                'operational_status' => 'active',
                'booked_by' => $actor->id,
                'booked_at' => now(),
            ]);

            foreach ($schedule as $row) {
                LoanInstallment::query()->create([
                    'loan_account_id' => $account->id,
                    'installment_no' => $row['installment_no'],
                    'due_date' => $row['due_date'],
                    'principal_due' => $row['principal_due'],
                    'interest_due' => $row['interest_due'],
                    'total_due' => $row['total_due'],
                    'status' => 'scheduled',
                ]);
            }

            $lockedReq->update([
                'loan_account_id' => $account->id,
                'status' => 'released',
                'released_by' => $actor->id,
                'released_at' => now(),
                'payment_reference' => $paymentReference,
            ]);

            $app->update(['status' => 'booked']);

            $this->auditLogger->log('loan_account.booked_and_disbursed', LoanAccount::class, $account->id, null, [
                'account_no' => $account->account_no,
                'net_proceeds' => $lockedReq->net_proceeds,
            ], $actor);

            $posting = app(LendingAccountingService::class)->recordLoanEvent(
                'loan_disbursement',
                $account,
                (string) $account->principal_amount,
                "disbursement-{$lockedReq->id}",
                $actor,
                DisbursementRequest::class,
                $lockedReq->id,
                ['principal' => (string) $account->principal_amount],
            );
            if (! $posting || $posting->status !== 'posted') {
                throw new LogicException('Loan release requires a posted lending journal; no subledger mutation was committed.');
            }

            return $account->fresh(['installments']);
        });
    }

    public function recordPayment(
        LoanAccount $account,
        string $amountDecimal,
        string $paymentDate,
        string $method,
        string $idempotencyKey,
        ?string $referenceNo,
        User $actor,
    ): PaymentReceipt {
        return DB::transaction(function () use ($account, $amountDecimal, $paymentDate, $method, $idempotencyKey, $referenceNo, $actor): PaymentReceipt {
            $existing = PaymentReceipt::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing;
            }

            /** @var LoanAccount $locked */
            $locked = LoanAccount::query()->whereKey($account->id)->lockForUpdate()->firstOrFail();

            $paymentCentavos = $this->computationService->toCentavos($amountDecimal);
            if ($paymentCentavos <= 0) {
                throw new InvalidArgumentException('Payment amount must be greater than zero.');
            }
            $outstandingCentavos = $this->computationService->toCentavos($locked->total_receivable_outstanding);
            if ($paymentCentavos > $outstandingCentavos) {
                throw new InvalidArgumentException('Payment exceeds the loan receivable outstanding; record an approved unapplied receipt instead.');
            }

            $receipt = PaymentReceipt::query()->create([
                'loan_account_id' => $locked->id,
                'idempotency_key' => $idempotencyKey,
                'payment_date' => $paymentDate,
                'amount' => $this->computationService->fromCentavos($paymentCentavos),
                'payment_method' => $method,
                'reference_no' => $referenceNo,
                'status' => 'posted',
                'recorded_by' => $actor->id,
            ]);

            // Allocate payment sequentially across unpaid installments (interest then principal)
            $remaining = $paymentCentavos;
            $installments = LoanInstallment::query()
                ->where('loan_account_id', $locked->id)
                ->whereNotIn('status', ['paid'])
                ->orderBy('installment_no')
                ->lockForUpdate()
                ->get();

            $totalInterestPaid = 0;
            $totalPrincipalPaid = 0;

            foreach ($installments as $inst) {
                if ($remaining <= 0) {
                    break;
                }

                $intOwed = $this->computationService->toCentavos($inst->interest_due) - $this->computationService->toCentavos($inst->interest_paid);
                $prinOwed = $this->computationService->toCentavos($inst->principal_due) - $this->computationService->toCentavos($inst->principal_paid);

                $intPay = min($remaining, max(0, $intOwed));
                $remaining -= $intPay;
                $totalInterestPaid += $intPay;

                $prinPay = min($remaining, max(0, $prinOwed));
                $remaining -= $prinPay;
                $totalPrincipalPaid += $prinPay;

                $newIntPaid = $this->computationService->toCentavos($inst->interest_paid) + $intPay;
                $newPrinPaid = $this->computationService->toCentavos($inst->principal_paid) + $prinPay;

                $fullyPaid = ($newIntPaid >= $this->computationService->toCentavos($inst->interest_due))
                    && ($newPrinPaid >= $this->computationService->toCentavos($inst->principal_due));

                $inst->update([
                    'interest_paid' => $this->computationService->fromCentavos($newIntPaid),
                    'principal_paid' => $this->computationService->fromCentavos($newPrinPaid),
                    'status' => $fullyPaid ? 'paid' : 'partially_paid',
                ]);
            }

            $newPrinOut = max(0, $this->computationService->toCentavos($locked->principal_outstanding) - $totalPrincipalPaid);
            $newIntOut = max(0, $this->computationService->toCentavos($locked->interest_outstanding) - $totalInterestPaid);
            $newTotalOut = $newPrinOut + $newIntOut;

            $locked->update([
                'principal_outstanding' => $this->computationService->fromCentavos($newPrinOut),
                'interest_outstanding' => $this->computationService->fromCentavos($newIntOut),
                'total_receivable_outstanding' => $this->computationService->fromCentavos($newTotalOut),
                'operational_status' => $newTotalOut === 0 ? 'settled' : $locked->operational_status,
            ]);

            $this->auditLogger->log('payment_receipt.posted', PaymentReceipt::class, $receipt->id, null, [
                'receipt_no' => $receipt->receipt_no,
                'amount' => $receipt->amount,
                'remaining_receivable' => $locked->total_receivable_outstanding,
            ], $actor);

            $lendingAcc = app(LendingAccountingService::class);
            if ($totalPrincipalPaid > 0) {
                $prinDec = $this->computationService->fromCentavos($totalPrincipalPaid);
                $posting = $lendingAcc->recordLoanEvent(
                    'loan_principal_repayment',
                    $locked,
                    $prinDec,
                    "repayment-prin-{$receipt->id}",
                    $actor,
                    PaymentReceipt::class,
                    $receipt->id,
                    ['principal' => '-'.$prinDec],
                );
                if (! $posting || $posting->status !== 'posted') {
                    throw new LogicException('Loan repayment requires a posted principal journal; receipt was rolled back.');
                }
            }
            if ($totalInterestPaid > 0) {
                $intDec = $this->computationService->fromCentavos($totalInterestPaid);
                $posting = $lendingAcc->recordLoanEvent(
                    'loan_interest_collection',
                    $locked,
                    $intDec,
                    "repayment-int-{$receipt->id}",
                    $actor,
                    PaymentReceipt::class,
                    $receipt->id,
                    ['interest' => '-'.$intDec],
                );
                if (! $posting || $posting->status !== 'posted') {
                    throw new LogicException('Loan repayment requires a posted interest journal; receipt was rolled back.');
                }
            }

            return $receipt;
        });
    }
}
