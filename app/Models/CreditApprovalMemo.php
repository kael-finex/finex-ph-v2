<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditApprovalMemo extends Model
{
    protected $fillable = [
        'loan_application_id', 'client_credit_limit_id', 'memo_date',
        'existing_exposure', 'proposed_exposure', 'proposed_limit',
        'headroom_after', 'excess_exposure', 'capacity_to_pay', 'key_financials',
        'delinquency_history', 'due_diligence_findings', 'credit_recommendation',
        'recommended_action', 'recommended_amount', 'recommended_tenor_months',
        'recommended_rate_percent', 'required_authority_tier', 'status',
        'prepared_by', 'recommended_by', 'approved_by', 'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'memo_date' => 'date',
            'existing_exposure' => 'decimal:2',
            'proposed_exposure' => 'decimal:2',
            'proposed_limit' => 'decimal:2',
            'headroom_after' => 'decimal:2',
            'excess_exposure' => 'decimal:2',
            'recommended_amount' => 'decimal:2',
            'recommended_rate_percent' => 'decimal:4',
            'capacity_to_pay' => 'array',
            'key_financials' => 'array',
            'delinquency_history' => 'array',
            'due_diligence_findings' => 'array',
            'approved_at' => 'datetime',
        ];
    }

    public function loanApplication(): BelongsTo
    {
        return $this->belongsTo(LoanApplication::class);
    }
}
