<?php

namespace App\Models\Accounting;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DebitNote extends Model
{
    protected $fillable = [
        'debit_note_number', 'supplier_bill_id', 'accounting_supplier_id',
        'note_date', 'amount', 'reason', 'status', 'journal_entry_id', 'created_by',
    ];

    protected $casts = ['note_date' => 'date', 'amount' => 'decimal:2'];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(AccountingSupplier::class, 'accounting_supplier_id');
    }
}
