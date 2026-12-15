<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoanApplicationKycProfile extends Model
{
    protected $fillable = [
        'loan_application_id', 'form_version', 'use_of_proceeds', 'business_profile',
        'owners_officers', 'bank_accounts', 'existing_debts', 'primary_signatory',
        'secondary_signatory', 'aml_background_declarations', 'consents',
        'sureties', 'flsc_office_use',
    ];

    protected function casts(): array
    {
        return [
            'use_of_proceeds' => 'array',
            'business_profile' => 'array',
            'owners_officers' => 'array',
            'bank_accounts' => 'array',
            'existing_debts' => 'array',
            'primary_signatory' => 'array',
            'secondary_signatory' => 'array',
            'aml_background_declarations' => 'array',
            'consents' => 'array',
            'sureties' => 'array',
            'flsc_office_use' => 'array',
        ];
    }

    public function loanApplication(): BelongsTo
    {
        return $this->belongsTo(LoanApplication::class);
    }
}
