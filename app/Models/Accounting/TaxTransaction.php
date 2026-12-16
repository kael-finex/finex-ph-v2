<?php

namespace App\Models\Accounting;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaxTransaction extends Model
{
    protected $fillable = [
        'tax_code_id', 'direction', 'source_type', 'source_id', 'transaction_date',
        'base_amount', 'tax_amount', 'counterparty_name', 'counterparty_tin', 'bir_form_ref', 'status',
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'base_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
    ];

    public function taxCode(): BelongsTo
    {
        return $this->belongsTo(TaxCode::class);
    }
}
