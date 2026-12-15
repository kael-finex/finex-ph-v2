<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrivacyRequest extends Model
{
    protected $fillable = [
        'request_number',
        'client_id',
        'request_type',
        'status',
        'legal_hold_blocked',
        'due_date',
        'handled_by',
        'resolution_notes',
        'resolved_at',
    ];

    protected $casts = [
        'legal_hold_blocked' => 'boolean',
        'due_date' => 'date',
        'resolved_at' => 'datetime',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
