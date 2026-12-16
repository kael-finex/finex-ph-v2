<?php

namespace App\Models\Accounting;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccountingPayment extends Model
{
    protected $fillable = [
        'payment_number', 'direction', 'payment_category', 'counterparty_type',
        'counterparty_id', 'counterparty_name', 'payment_date', 'payment_method',
        'bank_account_id', 'cash_account_id', 'amount', 'reference_no', 'status',
        'is_internal_transfer', 'idempotency_key', 'journal_entry_id',
        'created_by', 'approved_by', 'approved_at', 'released_by', 'released_at', 'notes',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'amount' => 'decimal:2',
        'is_internal_transfer' => 'boolean',
        'approved_at' => 'datetime',
        'released_at' => 'datetime',
    ];

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }
}
