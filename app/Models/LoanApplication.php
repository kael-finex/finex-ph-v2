<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class LoanApplication extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'uuid', 'application_no', 'primary_client_id', 'corporate_client_id', 'lead_id',
        'industry_id', 'checklist_template_id', 'loan_product_name', 'requested_amount', 'currency',
        'requested_term_months', 'loan_purpose', 'assigned_cro_id', 'assigned_cad_id',
        'assigned_department_id', 'workflow_instance_id', 'current_phase_code',
        'current_step_code', 'status', 'opportunity_stage', 'disbursed_outcome',
        'priority', 'next_action', 'next_activity_at', 'lost_reason', 'return_count', 'last_return_reason',
        'submitted_at', 'endorsed_at', 'due_at', 'version_lock', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'requested_amount' => 'decimal:2',
            'submitted_at' => 'datetime',
            'endorsed_at' => 'datetime',
            'due_at' => 'datetime',
            'next_activity_at' => 'datetime',
            'return_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $app): void {
            if (empty($app->uuid)) {
                $app->uuid = (string) Str::uuid();
            }
            if (empty($app->application_no)) {
                $app->application_no = 'APP-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));
            }
        });
    }

    public function primaryClient(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'primary_client_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'primary_client_id');
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }

    public function checklistTemplate(): BelongsTo
    {
        return $this->belongsTo(IndustryChecklistTemplate::class, 'checklist_template_id');
    }

    public function checklistItems(): HasMany
    {
        return $this->hasMany(ApplicationChecklistItem::class);
    }

    public function corporateClient(): BelongsTo
    {
        return $this->belongsTo(CorporateClient::class);
    }

    public function industry(): BelongsTo
    {
        return $this->belongsTo(Industry::class);
    }

    public function assignedCro(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_cro_id');
    }

    public function assignedCad(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_cad_id');
    }

    public function assignedDepartment(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'assigned_department_id');
    }

    public function workflowInstance(): BelongsTo
    {
        return $this->belongsTo(WorkflowInstance::class);
    }

    public function borrowers(): BelongsToMany
    {
        return $this->belongsToMany(Client::class, 'loan_application_borrowers')
            ->withPivot('borrower_role')
            ->withTimestamps();
    }

    public function verifications(): HasMany
    {
        return $this->hasMany(CreditVerification::class);
    }

    public function investigations(): HasMany
    {
        return $this->hasMany(CreditInvestigation::class);
    }

    public function financialAssessments(): HasMany
    {
        return $this->hasMany(FinancialAssessment::class);
    }

    public function complianceScreenings(): HasMany
    {
        return $this->hasMany(ComplianceScreening::class);
    }

    public function committeeReviews(): HasMany
    {
        return $this->hasMany(CreditCommitteeReview::class);
    }

    public function insuranceRecords(): HasMany
    {
        return $this->hasMany(InsuranceRecord::class);
    }

    public function documentation(): HasOne
    {
        return $this->hasOne(LoanDocumentation::class);
    }

    public function handoffs(): HasMany
    {
        return $this->hasMany(DepartmentHandoff::class);
    }

    public function pioneerDeclarations(): HasMany
    {
        return $this->hasMany(PioneerInsuranceDeclaration::class);
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'subject');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(WorkflowTask::class, 'workflow_instance_id', 'workflow_instance_id');
    }

    public function creditMemos(): HasMany
    {
        return $this->hasMany(CreditApprovalMemo::class);
    }

    public function externalCiReports(): HasMany
    {
        return $this->hasMany(ExternalCiReport::class);
    }

    public function disbursements(): HasMany
    {
        return $this->hasMany(DisbursementRequest::class);
    }

    public function creditWorkflowOverrides(): HasMany
    {
        return $this->hasMany(CreditWorkflowOverride::class);
    }

    public function calculations(): HasMany
    {
        return $this->hasMany(LoanCalculation::class)->latest('version_no');
    }
}
