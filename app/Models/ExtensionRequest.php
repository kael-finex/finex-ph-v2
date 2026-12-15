<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ExtensionRequest extends Model
{
    protected $fillable = [
        'request_no', 'loan_account_id', 'cheque_id', 'written_request_received_at',
        'original_due_date', 'requested_new_date', 'principal_at_request',
        'eligibility_status', 'decision', 'decided_by', 'decided_at',
        'fee_amount', 'fee_config_status', 'fee_settled_at',
        'hold_confirmed_by', 'hold_confirmed_at', 'status',
    ];

    protected function casts(): array
    {
        return [
            'written_request_received_at' => 'datetime',
            'original_due_date' => 'date',
            'requested_new_date' => 'date',
            'principal_at_request' => 'decimal:2',
            'fee_amount' => 'decimal:2',
            'decided_at' => 'datetime',
            'fee_settled_at' => 'datetime',
            'hold_confirmed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $ext): void {
            if (empty($ext->request_no)) {
                $ext->request_no = 'EXT-'.now()->format('Ymd').'-'.strtoupper(Str::random(4));
            }
        });
    }

    public function loanAccount(): BelongsTo
    {
        return $this->belongsTo(LoanAccount::class);
    }

    public function cheque(): BelongsTo
    {
        return $this->belongsTo(Cheque::class);
    }
}
