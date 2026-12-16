<?php

namespace App\Models\Accounting;

use Illuminate\Database\Eloquent\Model;

class SupplierBillLine extends Model
{
    protected $fillable = [
        'supplier_bill_id', 'chart_of_account_id', 'description',
        'quantity', 'unit_price', 'tax_rate', 'tax_amount', 'ewt_rate', 'ewt_amount', 'line_total',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'ewt_rate' => 'decimal:2',
        'ewt_amount' => 'decimal:2',
        'line_total' => 'decimal:2',
    ];
}
