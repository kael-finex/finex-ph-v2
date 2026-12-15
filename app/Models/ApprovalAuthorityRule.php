<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalAuthorityRule extends Model
{
    protected $fillable = [
        'code', 'authority_tier', 'role_name', 'min_amount', 'max_amount',
        'requires_committee', 'config_status', 'effective_from', 'effective_to',
        'approved_by', 'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'min_amount' => 'decimal:2',
            'max_amount' => 'decimal:2',
            'requires_committee' => 'boolean',
            'effective_from' => 'date',
            'effective_to' => 'date',
            'approved_at' => 'datetime',
        ];
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
