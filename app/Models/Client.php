<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Client extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'uuid', 'client_code', 'client_type', 'display_name', 'email', 'phone',
        'status', 'assigned_cro_id', 'assigned_department_id',
        'duplicate_review_status', 'duplicate_of_client_id', 'created_by',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $client): void {
            if (empty($client->uuid)) {
                $client->uuid = (string) Str::uuid();
            }
            if (empty($client->client_code)) {
                $client->client_code = 'CL-'.strtoupper(Str::random(8));
            }
        });
    }

    public function individualBorrower(): HasOne
    {
        return $this->hasOne(IndividualBorrower::class);
    }

    public function corporateClient(): HasOne
    {
        return $this->hasOne(CorporateClient::class);
    }

    public function assignedCro(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_cro_id');
    }

    public function assignedDepartment(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'assigned_department_id');
    }

    public function duplicateOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'duplicate_of_client_id');
    }

    public function loanApplications(): HasMany
    {
        return $this->hasMany(LoanApplication::class, 'primary_client_id');
    }
}
