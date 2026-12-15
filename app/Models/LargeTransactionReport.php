<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LargeTransactionReport extends Model
{
    protected $fillable = [
        'loan_application_id', 'version_no', 'source_type', 'analyst_id',
        'period_start', 'period_end', 'accounts_summary', 'monthly_metrics',
        'debt_estimates', 'debt_sustainability', 'issues_clarifications',
        'status', 'reviewed_by', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'accounts_summary' => 'array',
            'monthly_metrics' => 'array',
            'debt_estimates' => 'array',
            'debt_sustainability' => 'array',
            'issues_clarifications' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function loanApplication(): BelongsTo
    {
        return $this->belongsTo(LoanApplication::class);
    }
}
