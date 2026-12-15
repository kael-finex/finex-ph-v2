<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Lead extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'uuid', 'lead_code', 'company_or_name', 'contact_person', 'email', 'phone',
        'lead_source', 'referring_agent_name', 'industry_id', 'estimated_amount',
        'stage', 'assigned_cro_id', 'converted_client_id',
        'first_call_notes', 'borrowing_data_notes',
    ];

    protected function casts(): array
    {
        return ['estimated_amount' => 'decimal:2'];
    }

    protected static function booted(): void
    {
        static::creating(function (self $lead): void {
            if (empty($lead->uuid)) {
                $lead->uuid = (string) Str::uuid();
            }
            if (empty($lead->lead_code)) {
                $lead->lead_code = 'LD-'.strtoupper(Str::random(7));
            }
        });
    }

    public function assignedCro(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_cro_id');
    }

    public function convertedClient(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'converted_client_id');
    }

    public function industry(): BelongsTo
    {
        return $this->belongsTo(Industry::class);
    }
}
