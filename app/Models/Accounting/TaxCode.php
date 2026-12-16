<?php

namespace App\Models\Accounting;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TaxCode extends Model
{
    protected $fillable = [
        'code', 'name', 'tax_type', 'bir_form_code', 'default_rate',
        'is_inclusive', 'is_exempt', 'tax_account_id', 'config_status', 'is_active',
    ];

    protected $casts = [
        'default_rate' => 'decimal:2',
        'is_inclusive' => 'boolean',
        'is_exempt' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function rates(): HasMany
    {
        return $this->hasMany(TaxRate::class);
    }
}
