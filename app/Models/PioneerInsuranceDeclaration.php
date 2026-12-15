<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PioneerInsuranceDeclaration extends Model
{
    protected $fillable = [
        'insurance_record_id', 'loan_application_id', 'insured_person_name',
        'creditor_name', 'loan_amount', 'loan_term_months', 'beneficiary_name',
        'health_responses', 'pep_responses', 'signed_date',
    ];

    protected function casts(): array
    {
        return [
            'loan_amount' => 'decimal:2',
            'health_responses' => 'array',
            'pep_responses' => 'array',
            'signed_date' => 'date',
        ];
    }

    public function insuranceRecord(): BelongsTo
    {
        return $this->belongsTo(InsuranceRecord::class);
    }
}
