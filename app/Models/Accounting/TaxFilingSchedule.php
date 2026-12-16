<?php

namespace App\Models\Accounting;

use Illuminate\Database\Eloquent\Model;

class TaxFilingSchedule extends Model
{
    protected $fillable = [
        'bir_form_code', 'period_label', 'deadline_date', 'estimated_amount',
        'paid_amount', 'status', 'filed_at', 'paid_at', 'notes',
    ];

    protected $casts = [
        'deadline_date' => 'date',
        'estimated_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'filed_at' => 'datetime',
        'paid_at' => 'datetime',
    ];
}
