<?php

namespace App\Models\Accounting;

use App\Models\LoanAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoanSubledgerEntry extends Model
{
    protected $fillable = [
        'loan_account_id', 'event_type', 'transaction_date', 'principal_delta',
        'interest_delta', 'fee_delta', 'penalty_delta', 'journal_entry_id', 'idempotency_key',
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'principal_delta' => 'decimal:2',
        'interest_delta' => 'decimal:2',
        'fee_delta' => 'decimal:2',
        'penalty_delta' => 'decimal:2',
    ];

    public function loanAccount(): BelongsTo
    {
        return $this->belongsTo(LoanAccount::class);
    }
}
