<?php

namespace App\Domain\LoanComputation;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * Authoritative FINEX add-on loan computation service.
 *
 * All monetary operations use Brick\Math decimal arithmetic and are rounded
 * to centavos only at the documented monetary boundaries. The calculation
 * policy is versioned so an approved historical term sheet is never silently
 * recalculated under a later policy.
 */
class LoanComputationService
{
    public const POLICY_VERSION = 'finex-addon-v1';

    private const ROUNDING_POLICY = 'HALF_UP_TO_CENTAVO';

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
        $principal = $this->decimal($principalDecimal, 'principal');
        $monthlyRate = $this->decimal($monthlyRateDecimal, 'monthly interest rate');
        $processingRate = $this->decimal($processingFeeRateDecimal, 'processing fee rate');
        $allowanceRate = $this->decimal($allowanceRateDecimal, 'insurance/DST allowance rate');
        $dstPer200 = $this->decimal($dstPer200Decimal, 'DST per PHP 200');

        if (! $principal->isPositive()) {
            throw new InvalidArgumentException('Principal must be greater than zero.');
        }
        foreach ([
            'monthly interest rate' => $monthlyRate,
            'processing fee rate' => $processingRate,
            'insurance/DST allowance rate' => $allowanceRate,
            'DST per PHP 200' => $dstPer200,
        ] as $label => $value) {
            if ($value->isNegative()) {
                throw new InvalidArgumentException(ucfirst($label).' cannot be negative.');
            }
        }
        if ($tenorMonths < 1 || $tenorMonths > 120) {
            throw new InvalidArgumentException('Term must be between 1 and 120 months.');
        }
        if (! in_array($frequency, ['semi_monthly', 'monthly'], true)) {
            throw new InvalidArgumentException('Payment frequency must be semi_monthly or monthly.');
        }

        $loanDate = $this->parseDate($loanDateStr, 'loan date');
        $firstPaymentDate = $this->parseDate($firstPaymentDateStr, 'first payment date');
        if (! $firstPaymentDate->isAfter($loanDate)) {
            throw new InvalidArgumentException('First payment date must be after the loan date.');
        }
        $periodsPerMonth = $frequency === 'semi_monthly' ? 2 : 1;
        $numberOfPayments = $tenorMonths * $periodsPerMonth;
        $daysBeforeFirstPayment = (int) $loanDate->diffInDays($firstPaymentDate);
        $extraInterestDays = max(0, $daysBeforeFirstPayment - 15);

        $processingFee = $this->money($principal->multipliedBy($processingRate));
        $allowance = $this->money($principal->multipliedBy($allowanceRate));

        $finalPaymentDate = $firstPaymentDate;
        for ($i = 2; $i <= $numberOfPayments; $i++) {
            $finalPaymentDate = $this->nextInstallmentDate($finalPaymentDate, $frequency);
        }
        $termDays = max(1, (int) $loanDate->diffInDays($finalPaymentDate));
        $dst = $this->money(
            $principal
                ->multipliedBy($dstPer200)
                ->multipliedBy((string) $termDays)
                ->dividedBy('73000', 8, RoundingMode::HalfUp),
        );
        $insurance = $allowance->minus($dst);
        if ($insurance->isNegative()) {
            $insurance = BigDecimal::zero();
        }

        $totalDeductions = $processingFee->plus($dst)->plus($insurance);
        $netProceeds = $principal->minus($totalDeductions);
        if ($netProceeds->isNegative()) {
            throw new InvalidArgumentException('Deductions cannot exceed the principal.');
        }

        $regularPrincipal = $this->money($principal->dividedBy((string) $numberOfPayments, 2, RoundingMode::HalfUp));
        $regularInterest = $this->money($principal->multipliedBy($monthlyRate)->dividedBy((string) $periodsPerMonth, 2, RoundingMode::HalfUp));
        $extraInterest = $this->money(
            $principal
                ->multipliedBy($monthlyRate)
                ->multipliedBy((string) $extraInterestDays)
                ->dividedBy('30', 2, RoundingMode::HalfUp),
        );

        $schedule = [];
        $allocatedPrincipal = BigDecimal::zero();
        $totalInterest = BigDecimal::zero();
        $dueDate = $firstPaymentDate;

        for ($installmentNo = 1; $installmentNo <= $numberOfPayments; $installmentNo++) {
            if ($installmentNo > 1) {
                $dueDate = $this->nextInstallmentDate($dueDate, $frequency);
            }

            $principalDue = $installmentNo === $numberOfPayments
                ? $this->money($principal->minus($allocatedPrincipal))
                : $regularPrincipal;
            $interestDue = $regularInterest->plus($installmentNo === 1 ? $extraInterest : BigDecimal::zero());
            $interestDue = $this->money($interestDue);
            $totalDue = $this->money($principalDue->plus($interestDue));
            $allocatedPrincipal = $allocatedPrincipal->plus($principalDue);
            $totalInterest = $totalInterest->plus($interestDue);

            $schedule[] = [
                'installment_no' => $installmentNo,
                'due_date' => $dueDate->toDateString(),
                'principal_due' => $this->moneyString($principalDue),
                'regular_interest_due' => $this->moneyString($regularInterest),
                'extra_days_interest_due' => $this->moneyString($installmentNo === 1 ? $extraInterest : BigDecimal::zero()),
                'interest_due' => $this->moneyString($interestDue),
                'total_due' => $this->moneyString($totalDue),
                'principal_balance' => $this->moneyString($principal->minus($allocatedPrincipal)),
            ];
        }

        return [
            'policy_version' => self::POLICY_VERSION,
            'rounding_policy' => self::ROUNDING_POLICY,
            'number_of_payments' => $numberOfPayments,
            'days_before_first_payment' => $daysBeforeFirstPayment,
            'extra_interest_days' => $extraInterestDays,
            'term_days' => $termDays,
            'maturity_date' => $finalPaymentDate->toDateString(),
            'processing_fee' => $this->moneyString($processingFee),
            'dst_amount' => $this->moneyString($dst),
            'insurance_fee' => $this->moneyString($insurance),
            'total_deductions' => $this->moneyString($totalDeductions),
            'net_proceeds' => $this->moneyString($netProceeds),
            'regular_interest_per_installment' => $this->moneyString($regularInterest),
            'extra_days_interest_amount' => $this->moneyString($extraInterest),
            'total_interest' => $this->moneyString($totalInterest),
            'total_payable' => $this->moneyString($principal->plus($totalInterest)),
            'regular_principal_installment' => $this->moneyString($regularPrincipal),
            'final_principal_installment' => $schedule[$numberOfPayments - 1]['principal_due'],
            'regular_installment' => $this->moneyString($regularPrincipal->plus($regularInterest)),
            'schedule' => $schedule,
        ];
    }

    private function nextInstallmentDate(CarbonImmutable $current, string $frequency): CarbonImmutable
    {
        if ($frequency === 'monthly') {
            return $current->addMonthNoOverflow();
        }

        return $current->day === 10
            ? $current->setDay(25)
            : $current->addMonthNoOverflow()->setDay(10);
    }

    private function parseDate(string $value, string $label): CarbonImmutable
    {
        try {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $value, 'Asia/Manila');
        } catch (\Throwable) {
            throw new InvalidArgumentException(ucfirst($label).' must use YYYY-MM-DD format.');
        }
        if (! $date || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException(ucfirst($label).' must use a valid YYYY-MM-DD date.');
        }

        return $date;
    }

    private function decimal(string|int|float $value, string $label): BigDecimal
    {
        $raw = is_string($value) ? trim($value) : (string) $value;
        if ($raw === '' || ! preg_match('/^-?(?:\d+)(?:\.\d+)?$/', $raw)) {
            throw new InvalidArgumentException(ucfirst($label).' must be a valid decimal value.');
        }

        try {
            return BigDecimal::of($raw);
        } catch (\Throwable) {
            throw new InvalidArgumentException(ucfirst($label).' must be a valid decimal value.');
        }
    }

    private function money(BigDecimal $value): BigDecimal
    {
        return $value->toScale(2, RoundingMode::HalfUp);
    }

    private function moneyString(BigDecimal $value): string
    {
        return $this->money($value)->__toString();
    }

    /** Compatibility helpers used by the idempotent servicing allocator. */
    public function toCentavos(string|int|float $amount): int
    {
        return $this->decimal($amount, 'amount')->toScale(2, RoundingMode::HalfUp)->multipliedBy('100')->toInt();
    }

    public function fromCentavos(int $centavos): string
    {
        return $this->moneyString(BigDecimal::of($centavos)->dividedBy('100', 2, RoundingMode::HalfUp));
    }
}
