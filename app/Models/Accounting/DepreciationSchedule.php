<?php

namespace App\Models\Accounting;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DepreciationSchedule extends Model
{
    protected $fillable = [
        'fixed_asset_id', 'accounting_period_id', 'depreciation_amount',
        'accumulated_after', 'nbv_after', 'status', 'journal_entry_id',
    ];

    protected $casts = [
        'depreciation_amount' => 'decimal:2',
        'accumulated_after' => 'decimal:2',
        'nbv_after' => 'decimal:2',
    ];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(FixedAsset::class, 'fixed_asset_id');
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(AccountingPeriod::class, 'accounting_period_id');
    }
}
