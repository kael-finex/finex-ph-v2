<?php

namespace App\Models\Accounting;

use Illuminate\Database\Eloquent\Model;

class BankStatementLine extends Model
{
    protected $fillable = [
        'bank_statement_import_id', 'bank_account_id', 'line_date', 'description',
        'reference_no', 'debit_amount', 'credit_amount', 'balance', 'match_status',
    ];

    protected $casts = [
        'line_date' => 'date',
        'debit_amount' => 'decimal:2',
        'credit_amount' => 'decimal:2',
        'balance' => 'decimal:2',
    ];
}
