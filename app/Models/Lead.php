<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Lead extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'uuid', 'lead_code', 'first_name', 'last_name', 'company_or_name', 'contact_person', 'email', 'phone',
        'lead_source', 'referring_agent_name', 'industry_id', 'business_entity_type', 'checklist_template_id',
        'business_address', 'estimated_amount', 'loan_purpose', 'stage', 'stage_entered_at', 'priority',
        'next_follow_up_at', 'last_contacted_at', 'assigned_cro_id', 'assigned_department_id',
        'converted_client_id', 'converted_opportunity_id', 'converted_at', 'converted_by',
        'first_call_notes', 'borrowing_data_notes', 'lost_reason', 'version_lock',
        'deleted_by',
    ];

    protected function casts(): array
    {
        return [
            'estimated_amount' => 'decimal:2',
            'next_follow_up_at' => 'datetime',
            'last_contacted_at' => 'datetime',
            'converted_at' => 'datetime',
            'stage_entered_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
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

    public function checklistTemplate(): BelongsTo
    {
        return $this->belongsTo(IndustryChecklistTemplate::class, 'checklist_template_id');
    }

    public function convertedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'converted_by');
    }

    public function checklistItems(): HasMany
    {
        return $this->hasMany(LeadChecklistItem::class);
    }

    public function assignedDepartment(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'assigned_department_id');
    }

    public function convertedOpportunity(): BelongsTo
    {
        return $this->belongsTo(LoanApplication::class, 'converted_opportunity_id');
    }
}
