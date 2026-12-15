<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class CollectionCase extends Model
{
    protected $fillable = [
        'case_no', 'loan_account_id', 'bounced_cheque_id', 'track', 'bounce_count',
        'first_bounce_date', 'notice_of_dishonor_sent_at', 'field_visit_due_at',
        'field_visit_completed_at', 'second_bounce_legal_notified_at',
        'legal_endorsement_eligible_at', 'endorsed_to_legal_at', 'status',
        'assigned_officer_id', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'first_bounce_date' => 'date',
            'notice_of_dishonor_sent_at' => 'datetime',
            'field_visit_due_at' => 'datetime',
            'field_visit_completed_at' => 'datetime',
            'second_bounce_legal_notified_at' => 'datetime',
            'legal_endorsement_eligible_at' => 'datetime',
            'endorsed_to_legal_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $case): void {
            if (empty($case->case_no)) {
                $case->case_no = 'COL-'.now()->format('Ymd').'-'.strtoupper(Str::random(4));
            }
        });
    }

    public function loanAccount(): BelongsTo
    {
        return $this->belongsTo(LoanAccount::class);
    }

    public function bouncedCheque(): BelongsTo
    {
        return $this->belongsTo(Cheque::class, 'bounced_cheque_id');
    }
}
