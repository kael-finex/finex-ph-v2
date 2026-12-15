<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PaymentReceipt extends Model
{
    protected $fillable = [
        'uuid', 'receipt_no', 'loan_account_id', 'idempotency_key',
        'payment_date', 'amount', 'payment_method', 'reference_no',
        'status', 'recorded_by', 'reversed_by', 'reversed_at', 'reversal_reason',
    ];

    protected function casts(): array
    {
        return [
            'payment_date' => 'date',
            'amount' => 'decimal:2',
            'reversed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $rec): void {
            if (empty($rec->uuid)) {
                $rec->uuid = (string) Str::uuid();
            }
            if (empty($rec->receipt_no)) {
                $rec->receipt_no = 'OR-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));
            }
        });
    }

    public function loanAccount(): BelongsTo
    {
        return $this->belongsTo(LoanAccount::class);
    }
}
