<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Permission\Models\Role;

class TemporaryDelegation extends Model
{
    protected $fillable = [
        'delegator_id',
        'delegate_id',
        'role_id',
        'department_id',
        'reason',
        'starts_at',
        'ends_at',
        'revoked_at',
        'revoked_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function delegator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delegator_id');
    }

    public function delegate(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delegate_id');
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function isCurrentlyActive(): bool
    {
        $now = now();

        return $this->revoked_at === null
            && $this->delegator_id !== $this->delegate_id
            && $now->between($this->starts_at, $this->ends_at);
    }
}
