<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DepartmentHandoff extends Model
{
    protected $fillable = [
        'loan_application_id', 'from_department_id', 'to_department_id',
        'initiated_by', 'acknowledged_by', 'status', 'notes', 'return_reason',
        'handed_off_at', 'acknowledged_at',
    ];

    protected function casts(): array
    {
        return [
            'handed_off_at' => 'datetime',
            'acknowledged_at' => 'datetime',
        ];
    }

    public function loanApplication(): BelongsTo
    {
        return $this->belongsTo(LoanApplication::class);
    }

    public function fromDepartment(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'from_department_id');
    }

    public function toDepartment(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'to_department_id');
    }

    public function initiator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initiated_by');
    }

    public function acknowledger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }
}
