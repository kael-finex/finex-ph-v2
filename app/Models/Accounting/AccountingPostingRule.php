<?php

namespace App\Models\Accounting;

use App\Models\ChartOfAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountingPostingRule extends Model
{
    protected $fillable = [
        'event_code', 'event_name', 'accounting_journal_id', 'debit_account_id',
        'credit_account_id', 'auto_post', 'is_active', 'config_status', 'policy_notes',
    ];

    protected $casts = [
        'auto_post' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function journal(): BelongsTo
    {
        return $this->belongsTo(AccountingJournal::class, 'accounting_journal_id');
    }

    public function debitAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'debit_account_id');
    }

    public function creditAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'credit_account_id');
    }
}
