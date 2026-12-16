<?php

namespace App\Models\Accounting;

use Illuminate\Database\Eloquent\Model;

class BankReconciliationMatch extends Model
{
    protected $fillable = ['bank_reconciliation_id', 'bank_statement_line_id', 'bank_transaction_id', 'matched_amount'];

    protected $casts = ['matched_amount' => 'decimal:2'];
}
