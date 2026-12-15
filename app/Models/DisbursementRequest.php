<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class DisbursementRequest extends Model
{
    protected $fillable = [
        'uuid', 'request_no', 'loan_application_id', 'loan_account_id',
        'idempotency_key', 'gross_amount', 'total_deductions', 'net_proceeds',
        'status', 'prepared_by', 'approved_by', 'approved_at',
        'released_by', 'released_at', 'payment_reference',
    ];

    protected function casts(): array
    {
        return [
            'gross_amount' => 'decimal:2',
            'total_deductions' => 'decimal:2',
            'net_proceeds' => 'decimal:2',
            'approved_at' => 'datetime',
            'released_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $req): void {
            if (empty($req->uuid)) {
                $req->uuid = (string) Str::uuid();
            }
            if (empty($req->request_no)) {
                $req->request_no = 'DR-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));
            }
        });
    }

    public function loanApplication(): BelongsTo
    {
        return $this->belongsTo(LoanApplication::class);
    }

    public function loanAccount(): BelongsTo
    {
        return $this->belongsTo(LoanAccount::class);
    }
}
