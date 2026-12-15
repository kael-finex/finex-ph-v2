<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExternalCiReport extends Model
{
    protected $fillable = [
        'loan_application_id', 'report_type', 'visit_date', 'report_date',
        'investigator_id', 'form_data', 'red_flags', 'recommendation',
        'review_status', 'reviewed_by', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
            'report_date' => 'date',
            'form_data' => 'array',
            'red_flags' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function loanApplication(): BelongsTo
    {
        return $this->belongsTo(LoanApplication::class);
    }

    public function investigator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'investigator_id');
    }
}
