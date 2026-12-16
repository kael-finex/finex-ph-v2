<?php

namespace App\Models\Accounting;

use Illuminate\Database\Eloquent\Model;

class InternalTransfer extends Model
{
    protected $fillable = [
        'transfer_number', 'from_bank_account_id', 'to_bank_account_id',
        'from_cash_account_id', 'to_cash_account_id', 'transfer_date',
        'amount', 'status', 'memo', 'journal_entry_id', 'created_by',
    ];

    protected $casts = ['transfer_date' => 'date', 'amount' => 'decimal:2'];
}
