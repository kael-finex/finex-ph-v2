<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComplianceScreening extends Model
{
    protected $fillable = [
        'loan_application_id', 'subject_client_id', 'screening_type',
        'status', 'findings', 'escalation_notes', 'screened_by',
        'screened_at', 'certified_by', 'certified_at', 'aml_status',
    ];

    protected function casts(): array
    {
        return [
            'screened_at' => 'datetime',
            'certified_at' => 'datetime',
        ];
    }

    public function loanApplication(): BelongsTo
    {
        return $this->belongsTo(LoanApplication::class);
    }

    public function subjectClient(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'subject_client_id');
    }

    public function screener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'screened_by');
    }

    public function certifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'certified_by');
    }
}
