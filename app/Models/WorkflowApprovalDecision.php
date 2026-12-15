<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkflowApprovalDecision extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'approval_request_id', 'approver_id', 'sequence_no', 'decision', 'reason', 'delegation_id', 'decided_at',
    ];

    protected function casts(): array
    {
        return ['decided_at' => 'datetime'];
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }
}
