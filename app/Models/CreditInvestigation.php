<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditInvestigation extends Model
{
    protected $fillable = [
        'loan_application_id', 'investigation_type', 'subject_client_id',
        'assigned_investigator_id', 'visit_type', 'location_summary',
        'scheduled_date', 'start_time', 'end_time', 'location', 'appointment_status',
        'rescheduled_from_id', 'cancellation_reason', 'notes', 'document_id',
        'photos_document_id', 'barangay_verification_document_id', 'business_permit_office_verification_document_id',
        'status', 'findings', 'bplo_barangay_verified', 'reviewed_by', 'reviewed_at',
        'submitted_by', 'submitted_at', 'verification_status', 'verification_notes', 'verified_by', 'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'bplo_barangay_verified' => 'boolean',
            'reviewed_at' => 'datetime',
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function loanApplication(): BelongsTo
    {
        return $this->belongsTo(LoanApplication::class);
    }

    public function subjectClient(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'subject_client_id');
    }

    public function investigator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_investigator_id');
    }

    public function reportDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'document_id');
    }

    public function photosDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'photos_document_id');
    }

    public function barangayVerificationDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'barangay_verification_document_id');
    }

    public function businessPermitOfficeVerificationDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'business_permit_office_verification_document_id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
