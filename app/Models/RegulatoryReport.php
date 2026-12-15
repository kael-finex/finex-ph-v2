<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegulatoryReport extends Model
{
    protected $fillable = [
        'report_code',
        'report_type',
        'period_label',
        'status',
        'config_status',
        'record_count',
        'total_amount',
        'prepared_by',
        'reviewed_by',
        'submitted_at',
        'notes',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'submitted_at' => 'datetime',
    ];

    public function preparer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
