<?php

namespace App\Models\Accounting;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccountingSupplier extends Model
{
    protected $fillable = [
        'supplier_code', 'name', 'tin', 'tax_classification', 'email', 'phone',
        'address', 'payment_terms_days', 'payable_account_id', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function bills(): HasMany
    {
        return $this->hasMany(SupplierBill::class);
    }
}
