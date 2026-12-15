<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InsuranceRecord extends Model
{
    protected $fillable = [
        'loan_application_id', 'provider_or_broker', 'application_reference',
        'quotation_reference', 'quotation_amount', 'coverage_details',
        'status', 'policy_number', 'expiry_date', 'assigned_to',
    ];

    protected function casts(): array
    {
        return [
            'quotation_amount' => 'decimal:2',
            'expiry_date' => 'date',
        ];
    }

    public function loanApplication(): BelongsTo
    {
        return $this->belongsTo(LoanApplication::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}
