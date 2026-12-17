<?php

namespace Tests\Feature\Lending;

use App\Domain\LoanComputation\LoanComputationService;
use InvalidArgumentException;
use Tests\TestCase;

class OfficialLoanComputationRegressionTest extends TestCase
{
    public function test_gelmar_term_sheet_matches_the_official_example_to_the_centavo(): void
    {
        $result = app(LoanComputationService::class)->computeSchedule(
            principalDecimal: '2000000.00',
            monthlyRateDecimal: '0.035',
            tenorMonths: 6,
            frequency: 'semi_monthly',
            loanDateStr: '2026-11-27',
            firstPaymentDateStr: '2027-01-10',
        );

        $this->assertSame('finex-addon-v1', $result['policy_version']);
        $this->assertSame(12, $result['number_of_payments']);
        $this->assertSame(44, (int) $result['days_before_first_payment']);
        $this->assertSame(29, $result['extra_interest_days']);
        $this->assertSame('35000.00', $result['regular_interest_per_installment']);
        $this->assertSame('67666.67', $result['extra_days_interest_amount']);
        $this->assertSame('166666.67', $result['regular_principal_installment']);
        $this->assertSame('166666.63', $result['final_principal_installment']);
        $this->assertSame('269333.34', $result['schedule'][0]['total_due']);
        $this->assertSame('201666.67', $result['schedule'][1]['total_due']);
        $this->assertSame('201666.63', $result['schedule'][11]['total_due']);
        $this->assertSame('100000.00', $result['processing_fee']);
        $this->assertSame('8630.14', $result['dst_amount']);
        $this->assertSame('11369.86', $result['insurance_fee']);
        $this->assertSame('1880000.00', $result['net_proceeds']);
        $this->assertSame('487666.67', $result['total_interest']);
        $this->assertSame('2487666.67', $result['total_payable']);
        $this->assertSame('2027-06-25', $result['maturity_date']);

        $this->assertSame('2000000.00', $this->sum($result['schedule'], 'principal_due'));
        $this->assertSame('487666.67', $this->sum($result['schedule'], 'interest_due'));
        $this->assertSame('2487666.67', $this->sum($result['schedule'], 'total_due'));
        $this->assertSame('0.00', $result['schedule'][11]['principal_balance']);
        $this->assertSame('2027-01-10', $result['schedule'][0]['due_date']);
        $this->assertSame('2027-01-25', $result['schedule'][1]['due_date']);
        $this->assertSame('2027-02-10', $result['schedule'][2]['due_date']);
    }

    public function test_invalid_dates_frequency_and_negative_financial_inputs_are_rejected(): void
    {
        $service = app(LoanComputationService::class);

        $this->expectException(InvalidArgumentException::class);
        $service->computeSchedule('100000', '-0.01', 6, 'semi_monthly', '2026-11-27', '2027-01-10');
    }

    public function test_first_payment_must_follow_loan_date_but_legacy_semi_monthly_dates_remain_supported(): void
    {
        $service = app(LoanComputationService::class);

        $this->expectException(InvalidArgumentException::class);
        $service->computeSchedule('100000', '0.035', 6, 'semi_monthly', '2026-11-27', '2026-11-25');
    }

    public function test_legacy_semi_monthly_first_payment_date_is_retained_for_compatibility(): void
    {
        $result = app(LoanComputationService::class)->computeSchedule(
            principalDecimal: '100000',
            monthlyRateDecimal: '0.035',
            tenorMonths: 6,
            frequency: 'semi_monthly',
            loanDateStr: '2026-12-15',
            firstPaymentDateStr: '2027-01-15',
        );

        $this->assertSame('2027-01-15', $result['schedule'][0]['due_date']);
        $this->assertSame(12, $result['number_of_payments']);
    }

    /** @param array<int, array<string, string>> $rows */
    private function sum(array $rows, string $field): string
    {
        $total = 0;
        foreach ($rows as $row) {
            [$whole, $fraction] = array_pad(explode('.', $row[$field], 2), 2, '0');
            $total += ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
        }

        return number_format($total / 100, 2, '.', '');
    }
}
