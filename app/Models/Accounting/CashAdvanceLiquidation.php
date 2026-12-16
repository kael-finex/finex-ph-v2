<?php

namespace App\Models\Accounting;

use Illuminate\Database\Eloquent\Model;

class CashAdvanceLiquidation extends Model
{
    protected $fillable = ['cash_advance_id', 'liquidation_date', 'expense_amount', 'cash_returned', 'reimbursement_amount', 'notes', 'journal_entry_id', 'created_by'];

    protected $casts = [
        'liquidation_date' => 'date',
        'expense_amount' => 'decimal:2',
        'cash_returned' => 'decimal:2',
        'reimbursement_amount' => 'decimal:2',
    ];
}
