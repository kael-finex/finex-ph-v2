<?php

namespace App\Models\Accounting;

use Illuminate\Database\Eloquent\Model;

class PettyCashTransaction extends Model
{
    protected $fillable = ['petty_cash_fund_id', 'voucher_number', 'transaction_type', 'transaction_date', 'amount', 'description', 'status', 'created_by'];

    protected $casts = ['transaction_date' => 'date', 'amount' => 'decimal:2'];
}
