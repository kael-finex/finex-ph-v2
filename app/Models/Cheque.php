<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Cheque extends Model
{
    protected $fillable = [
        'loan_account_id', 'loan_installment_id', 'cheque_number', 'bank_name',
        'account_number_masked', 'amount', 'original_due_date', 'current_deposit_date',
        'is_security_cheque', 'status', 'physical_custody_holder_id', 'received_date',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'original_due_date' => 'date',
            'current_deposit_date' => 'date',
            'received_date' => 'date',
            'is_security_cheque' => 'boolean',
        ];
    }

    public function loanAccount(): BelongsTo
    {
        return $this->belongsTo(LoanAccount::class);
    }
}
