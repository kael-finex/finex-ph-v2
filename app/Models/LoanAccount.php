<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class LoanAccount extends Model
{
    protected $fillable = [
        'uuid', 'account_no', 'loan_application_id', 'primary_client_id',
        'principal_amount', 'total_interest', 'total_payable',
        'principal_outstanding', 'interest_outstanding', 'total_receivable_outstanding',
        'monthly_interest_rate', 'tenor_months', 'payment_frequency',
        'loan_date', 'first_payment_date', 'maturity_date',
        'operational_status', 'days_past_due', 'booked_by', 'booked_at',
    ];

    protected function casts(): array
    {
        return [
            'principal_amount' => 'decimal:2',
            'total_interest' => 'decimal:2',
            'total_payable' => 'decimal:2',
            'principal_outstanding' => 'decimal:2',
            'interest_outstanding' => 'decimal:2',
            'total_receivable_outstanding' => 'decimal:2',
            'loan_date' => 'date',
            'first_payment_date' => 'date',
            'maturity_date' => 'date',
            'booked_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $acc): void {
            if (empty($acc->uuid)) {
                $acc->uuid = (string) Str::uuid();
            }
            if (empty($acc->account_no)) {
                $acc->account_no = 'LN-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));
            }
        });
    }

    public function primaryClient(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'primary_client_id');
    }

    public function loanApplication(): BelongsTo
    {
        return $this->belongsTo(LoanApplication::class);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(LoanInstallment::class)->orderBy('installment_no');
    }

    public function paymentReceipts(): HasMany
    {
        return $this->hasMany(PaymentReceipt::class)->latest('payment_date');
    }
}
