<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IndividualBorrower extends Model
{
    protected $fillable = [
        'client_id', 'first_name', 'middle_name', 'last_name', 'suffix',
        'date_of_birth', 'nationality', 'civil_status', 'residential_address',
        'employment_status', 'employer_name', 'occupation', 'monthly_income',
        'id_type', 'id_number_masked', 'id_number_hash',
        'authorized_contact_name', 'authorized_contact_phone',
        'existing_lending_relationship',
    ];

    protected $hidden = [
        'id_number_hash',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'monthly_income' => 'decimal:2',
            'existing_lending_relationship' => 'boolean',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
