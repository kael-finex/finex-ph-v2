<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JournalEntry extends Model
{
    protected $fillable = [
        'entry_number',
        'accounting_journal_id',
        'accounting_period_id',
        'journal_type',
        'loan_account_id',
        'disbursement_request_id',
        'payment_receipt_id',
        'entry_date',
        'posting_date',
        'reference_number',
        'source_module',
        'source_type',
        'source_id',
        'department_id',
        'cost_center_id',
        'description',
        'status',
        'config_status',
        'total_debit',
        'total_credit',
        'created_by',
        'reviewed_by',
        'reviewed_at',
        'approved_by',
        'approved_at',
        'posted_by',
        'posted_at',
        'reversed_entry_id',
        'reversal_reason',
        'idempotency_key',
    ];

    protected $casts = [
        'entry_date' => 'date',
        'posting_date' => 'date',
        'total_debit' => 'decimal:2',
        'total_credit' => 'decimal:2',
        'reviewed_at' => 'datetime',
        'approved_at' => 'datetime',
        'posted_at' => 'datetime',
    ];

    public function lines(): HasMany
    {
        return $this->hasMany(JournalEntryLine::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }
}
