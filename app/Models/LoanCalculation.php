<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoanCalculation extends Model
{
    protected $fillable = [
        'loan_application_id', 'version_no', 'principal_amount', 'monthly_interest_rate',
        'tenor_months', 'payment_frequency', 'number_of_payments', 'loan_date',
        'first_payment_date', 'processing_fee_rate', 'insurance_dst_allowance_rate',
        'dst_per_200', 'processing_fee', 'dst_amount', 'insurance_fee',
        'total_deductions', 'net_proceeds', 'total_interest', 'total_payable',
        'regular_installment', 'schedule_snapshot', 'config_status', 'calculation_policy_version', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'principal_amount' => 'decimal:2',
            'monthly_interest_rate' => 'decimal:6',
            'loan_date' => 'date',
            'first_payment_date' => 'date',
            'processing_fee' => 'decimal:2',
            'dst_amount' => 'decimal:2',
            'insurance_fee' => 'decimal:2',
            'total_deductions' => 'decimal:2',
            'net_proceeds' => 'decimal:2',
            'total_interest' => 'decimal:2',
            'total_payable' => 'decimal:2',
            'regular_installment' => 'decimal:2',
            'schedule_snapshot' => 'array',
        ];
    }

    public function loanApplication(): BelongsTo
    {
        return $this->belongsTo(LoanApplication::class);
    }
}
