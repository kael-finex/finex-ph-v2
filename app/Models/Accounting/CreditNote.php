<?php

namespace App\Models\Accounting;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditNote extends Model
{
    protected $fillable = [
        'credit_note_number', 'customer_invoice_id', 'accounting_customer_id',
        'note_date', 'amount', 'reason', 'status', 'journal_entry_id', 'created_by',
    ];

    protected $casts = ['note_date' => 'date', 'amount' => 'decimal:2'];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(AccountingCustomer::class, 'accounting_customer_id');
    }
}
