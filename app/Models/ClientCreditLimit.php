<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientCreditLimit extends Model
{
    protected $fillable = [
        'client_id', 'approved_limit', 'existing_exposure', 'risk_tier',
        'status', 'approved_by', 'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'approved_limit' => 'decimal:2',
            'existing_exposure' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
