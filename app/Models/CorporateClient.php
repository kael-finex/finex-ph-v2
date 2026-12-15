<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CorporateClient extends Model
{
    protected $fillable = [
        'client_id', 'registered_name', 'trade_name',
        'registration_number_masked', 'registration_number_hash',
        'business_type', 'industry_code', 'business_address',
        'years_in_operation', 'business_activities',
        'existing_lending_relationship',
    ];

    protected $hidden = [
        'registration_number_hash',
    ];

    protected function casts(): array
    {
        return [
            'existing_lending_relationship' => 'boolean',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function representatives(): HasMany
    {
        return $this->hasMany(CorporateRepresentative::class);
    }
}
