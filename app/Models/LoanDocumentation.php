<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoanDocumentation extends Model
{
    protected $fillable = [
        'loan_application_id', 'lcps_reference', 'tila_reference', 'noa_reference',
        'client_approval_status', 'client_approved_at', 'signing_schedule_at',
        'signing_status', 'pdc_collection_status', 'notarization_status',
        'physical_custody_location', 'amla_cic_reported', 'dst_reported',
        'amla_reported', 'cic_reported', 'physical_file_transferred_at', 'phase6_handoff_ready',
    ];

    protected function casts(): array
    {
        return [
            'client_approved_at' => 'datetime',
            'signing_schedule_at' => 'datetime',
            'amla_cic_reported' => 'boolean',
            'amla_reported' => 'boolean',
            'cic_reported' => 'boolean',
            'physical_file_transferred_at' => 'datetime',
            'dst_reported' => 'boolean',
            'phase6_handoff_ready' => 'boolean',
        ];
    }

    public function loanApplication(): BelongsTo
    {
        return $this->belongsTo(LoanApplication::class);
    }
}
