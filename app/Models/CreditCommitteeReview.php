<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditCommitteeReview extends Model
{
    protected $fillable = [
        'loan_application_id', 'workflow_approval_request_id', 'meeting_date',
        'cutoff_met', 'readiness_status', 'decision', 'conditions',
        'decision_notes', 'decided_by', 'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'meeting_date' => 'date',
            'cutoff_met' => 'boolean',
            'decided_at' => 'datetime',
        ];
    }

    public function loanApplication(): BelongsTo
    {
        return $this->belongsTo(LoanApplication::class);
    }

    public function approvalRequest(): BelongsTo
    {
        return $this->belongsTo(WorkflowApprovalRequest::class, 'workflow_approval_request_id');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
