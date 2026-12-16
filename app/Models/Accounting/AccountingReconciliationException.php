<?php

namespace App\Models\Accounting;

use Illuminate\Database\Eloquent\Model;

class AccountingReconciliationException extends Model
{
    protected $fillable = [
        'exception_code', 'exception_type', 'source_type', 'source_id',
        'variance_amount', 'description', 'status', 'resolved_by', 'resolved_at',
    ];

    protected $casts = [
        'variance_amount' => 'decimal:2',
        'resolved_at' => 'datetime',
    ];
}
