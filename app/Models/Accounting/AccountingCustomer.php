<?php

namespace App\Models\Accounting;

use App\Models\Client;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccountingCustomer extends Model
{
    protected $fillable = [
        'customer_code', 'client_id', 'name', 'tin', 'email', 'phone',
        'billing_address', 'payment_terms_days', 'receivable_account_id', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(CustomerInvoice::class);
    }
}
