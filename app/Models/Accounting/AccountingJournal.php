<?php

namespace App\Models\Accounting;

use App\Models\ChartOfAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountingJournal extends Model
{
    protected $fillable = ['code', 'name', 'journal_type', 'default_account_id', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function defaultAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'default_account_id');
    }
}
