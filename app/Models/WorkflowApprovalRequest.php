<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class WorkflowApprovalRequest extends Model
{
    protected $fillable = [
        'uuid', 'reference_no', 'workflow_instance_id', 'workflow_step_id',
        'approval_type', 'mode', 'required_count', 'status', 'requested_by',
        'department_id', 'expires_at', 'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $req): void {
            if (empty($req->uuid)) {
                $req->uuid = (string) Str::uuid();
            }
            if (empty($req->reference_no)) {
                $req->reference_no = 'APR-'.strtoupper(Str::random(8));
            }
        });
    }

    public function instance(): BelongsTo
    {
        return $this->belongsTo(WorkflowInstance::class, 'workflow_instance_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decisions(): HasMany
    {
        return $this->hasMany(WorkflowApprovalDecision::class, 'approval_request_id');
    }
}
