<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditVerification extends Model
{
    protected $fillable = [
        'loan_application_id', 'subject_client_id', 'provider', 'reference_no',
        'requested_at', 'completed_at', 'assigned_to', 'status', 'findings',
        'reviewer_comments', 'reviewed_by', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
            'completed_at' => 'datetime',
            'reviewed_at' => 'datetime',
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

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
