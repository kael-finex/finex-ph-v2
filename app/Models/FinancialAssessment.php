<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancialAssessment extends Model
{
    protected $fillable = [
        'loan_application_id', 'version_no', 'analyst_id', 'status', 'currency',
        'gross_income', 'operating_expenses', 'existing_debt_service', 'net_cash_flow',
        'calculation_config_status', 'calculation_formula_ref',
        'bank_statement_summary', 'existing_borrowing_summary',
        'analyst_findings', 'recommendation', 'reviewed_by', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'gross_income' => 'decimal:2',
            'operating_expenses' => 'decimal:2',
            'existing_debt_service' => 'decimal:2',
            'net_cash_flow' => 'decimal:2',
            'reviewed_at' => 'datetime',
        ];
    }

    public function loanApplication(): BelongsTo
    {
        return $this->belongsTo(LoanApplication::class);
    }

    public function analyst(): BelongsTo
    {
        return $this->belongsTo(User::class, 'analyst_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
