<?php

namespace App\Models\Accounting;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountingPeriod extends Model
{
    protected $fillable = [
        'fiscal_year_id', 'code', 'name', 'period_type', 'start_date', 'end_date',
        'status', 'closing_checklist', 'closed_by', 'closed_at',
        'reopened_by', 'reopened_at', 'reopen_reason',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'closing_checklist' => 'array',
        'closed_at' => 'datetime',
        'reopened_at' => 'datetime',
    ];

    public function fiscalYear(): BelongsTo
    {
        return $this->belongsTo(FiscalYear::class);
    }
}
