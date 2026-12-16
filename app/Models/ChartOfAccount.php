<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChartOfAccount extends Model
{
    protected $fillable = [
        'account_code',
        'account_name',
        'account_type',
        'account_classification',
        'normal_balance',
        'parent_id',
        'is_active',
        'is_reconcilable',
        'is_control_account',
        'allow_direct_posting',
        'department_id',
        'opening_balance',
        'config_status',
        'archived_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_reconcilable' => 'boolean',
        'is_control_account' => 'boolean',
        'allow_direct_posting' => 'boolean',
        'opening_balance' => 'decimal:2',
        'archived_at' => 'datetime',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(JournalEntryLine::class);
    }
}
