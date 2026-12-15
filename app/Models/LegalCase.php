<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LegalCase extends Model
{
    protected $fillable = [
        'case_number',
        'collection_case_id',
        'loan_account_id',
        'client_id',
        'case_type',
        'status',
        'demand_letter_sent_at',
        'demand_deadline_date',
        'counsel_user_id',
        'endorsed_by',
        'legal_notes',
        'is_legal_hold',
    ];

    protected $casts = [
        'demand_letter_sent_at' => 'datetime',
        'demand_deadline_date' => 'date',
        'is_legal_hold' => 'boolean',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function loanAccount(): BelongsTo
    {
        return $this->belongsTo(LoanAccount::class);
    }

    public function collectionCase(): BelongsTo
    {
        return $this->belongsTo(CollectionCase::class);
    }

    public function counsel(): BelongsTo
    {
        return $this->belongsTo(User::class, 'counsel_user_id');
    }
}
