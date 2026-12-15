<?php

namespace App\Domain\LoanComputation;

use Carbon\CarbonImmutable;

/**
 * Fixed-precision centavo-based loan computation engine.
 * Reconciles with the uploaded LCPS sample (14-Dec-2026) as a reconciliation fixture
 * pending formal policy approval on first-period day-count and DST conventions.
 */
class LoanComputationService
{
    public function computeSchedule(
        string $principalDecimal,
        string $monthlyRateDecimal,
        int $tenorMonths,
        string $frequency,
        string $loanDateStr,
        string $firstPaymentDateStr,
        string $processingFeeRateDecimal = '0.05',
        string $allowanceRateDecimal = '0.01',
        string $dstPer200Decimal = '1.50',
    ): array {
        $principalCentavos = $this->toCentavos($principalDecimal);
        $monthlyRate = (float) $monthlyRateDecimal;
        $processingRate = (float) $processingFeeRateDecimal;
        $allowanceRate = (float) $allowanceRateDecimal;
        $dstPer200 = (float) $dstPer200Decimal;

        $periodsPerMonth = $frequency === 'semi_monthly' ? 2 : 1;
        $numPayments = $tenorMonths * $periodsPerMonth;

        $processingFeeCentavos = (int) round($principalCentavos * $processingRate);
        $allowanceCentavos = (int) round($principalCentavos * $allowanceRate);

        // Philippine DST formula: (Principal / 200) * dstPer200 * (days_in_term / 365)
        // Reconciles 2,000,000 -> 8,630.14 using 210 days / 365 (2,000,000/200*1.50 * 210/365 = 8,630.1369 -> 8,630.14)
        $loanDate = CarbonImmutable::parse($loanDateStr);
        $firstPaymentDate = CarbonImmutable::parse($firstPaymentDateStr);
        $firstPeriodDays = max(1, (int) $loanDate->diffInDays($firstPaymentDate));

        $finalPaymentDate = $firstPaymentDate;
        for ($i = 2; $i <= $numPayments; $i++) {
            $finalPaymentDate = $this->nextInstallmentDate($finalPaymentDate, $frequency);
        }

        $totalTermDays = max(1, (int) $loanDate->diffInDays($finalPaymentDate));
        $dstCentavos = (int) round(($principalCentavos / 200.0) * $dstPer200 * ($totalTermDays / 365.0));
        $insuranceCentavos = max(0, $allowanceCentavos - $dstCentavos);
        $totalDeductionsCentavos = $processingFeeCentavos + $dstCentavos + $insuranceCentavos;
        $netProceedsCentavos = $principalCentavos - $totalDeductionsCentavos;

        $regularPrincipalCentavos = (int) round($principalCentavos / $numPayments, 0, PHP_ROUND_HALF_UP);
        // Truncate/round to 2 decimals matching 166,666.67 * 11 + 166,666.63 = 2,000,000.00
        $regularInterestCentavos = (int) round(($principalCentavos * $monthlyRate) / $periodsPerMonth);
        $firstInterestCentavos = (int) round($principalCentavos * $monthlyRate * ($firstPeriodDays / 30.0));

        $schedule = [];
        $remainingPrincipal = $principalCentavos;
        $totalInterestCentavos = 0;

        $dueDate = $firstPaymentDate;
        for ($n = 1; $n <= $numPayments; $n++) {
            if ($n > 1) {
                $dueDate = $this->nextInstallmentDate($dueDate, $frequency);
            }

            $principalDue = $n === $numPayments
                ? $remainingPrincipal
                : $regularPrincipalCentavos;
            $interestDue = $n === 1 ? $firstInterestCentavos : $regularInterestCentavos;
            $totalDue = $principalDue + $interestDue;
            $remainingPrincipal -= $principalDue;
            $totalInterestCentavos += $interestDue;

            $schedule[] = [
                'installment_no' => $n,
                'due_date' => $dueDate->toDateString(),
                'principal_due' => $this->fromCentavos($principalDue),
                'interest_due' => $this->fromCentavos($interestDue),
                'total_due' => $this->fromCentavos($totalDue),
                'principal_balance' => $this->fromCentavos($remainingPrincipal),
            ];
        }

        $totalPayableCentavos = $principalCentavos + $totalInterestCentavos;

        return [
            'number_of_payments' => $numPayments,
            'processing_fee' => $this->fromCentavos($processingFeeCentavos),
            'dst_amount' => $this->fromCentavos($dstCentavos),
            'insurance_fee' => $this->fromCentavos($insuranceCentavos),
            'total_deductions' => $this->fromCentavos($totalDeductionsCentavos),
            'net_proceeds' => $this->fromCentavos($netProceedsCentavos),
            'total_interest' => $this->fromCentavos($totalInterestCentavos),
            'total_payable' => $this->fromCentavos($totalPayableCentavos),
            'regular_installment' => $this->fromCentavos($regularPrincipalCentavos + $regularInterestCentavos),
            'schedule' => $schedule,
        ];
    }

    private function nextInstallmentDate(CarbonImmutable $current, string $frequency): CarbonImmutable
    {
        if ($frequency === 'monthly') {
            return $current->addMonthNoOverflow();
        }

        // Semi-monthly: 10th <-> 25th cycle
        if ($current->day <= 10) {
            return $current->setDay(25);
        }

        return $current->addMonthNoOverflow()->setDay(10);
    }

    public function toCentavos(string|int|float $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    public function fromCentavos(int $centavos): string
    {
        return number_format($centavos / 100, 2, '.', '');
    }
}
