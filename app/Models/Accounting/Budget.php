<?php

namespace App\Models\Accounting;

use App\Models\Department;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Budget extends Model
{
    protected $fillable = [
        'budget_code', 'name', 'fiscal_year_id', 'department_id',
        'period_scope', 'status', 'total_allocated', 'created_by', 'approved_by',
    ];

    protected $casts = ['total_allocated' => 'decimal:2'];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(BudgetLine::class);
    }
}
