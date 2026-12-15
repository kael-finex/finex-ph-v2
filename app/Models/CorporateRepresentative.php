<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CorporateRepresentative extends Model
{
    protected $fillable = [
        'corporate_client_id', 'full_name', 'role_type',
        'ownership_percent', 'email', 'phone', 'is_primary_contact',
    ];

    protected function casts(): array
    {
        return [
            'ownership_percent' => 'decimal:2',
            'is_primary_contact' => 'boolean',
        ];
    }

    public function corporateClient(): BelongsTo
    {
        return $this->belongsTo(CorporateClient::class);
    }
}
