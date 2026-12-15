<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArProjectionItem extends Model
{
    protected $fillable = [
        'ar_projection_id', 'cheque_id', 'loan_account_id', 'cheque_status_at_meeting',
        'reminder_d11_sent_at', 'reminder_d9_sent_at', 'reminder_d8_called_at',
    ];

    public function cheque(): BelongsTo
    {
        return $this->belongsTo(Cheque::class);
    }
}
