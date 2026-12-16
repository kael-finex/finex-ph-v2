<?php

namespace App\Models\Accounting;

use App\Models\JournalEntry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountingEventPosting extends Model
{
    protected $fillable = [
        'idempotency_key', 'event_code', 'source_type', 'source_id',
        'journal_entry_id', 'amount', 'status', 'error_message',
    ];

    protected $casts = ['amount' => 'decimal:2'];

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }
}
