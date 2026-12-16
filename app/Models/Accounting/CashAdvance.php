<?php

namespace App\Models\Accounting;

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashAdvance extends Model
{
    protected $fillable = [
        'advance_number', 'employee_user_id', 'department_id', 'request_date',
        'due_liquidation_date', 'amount', 'liquidated_amount', 'purpose', 'status', 'approved_by',
    ];

    protected $casts = [
        'request_date' => 'date',
        'due_liquidation_date' => 'date',
        'amount' => 'decimal:2',
        'liquidated_amount' => 'decimal:2',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_user_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function liquidations(): HasMany
    {
        return $this->hasMany(CashAdvanceLiquidation::class);
    }
}
