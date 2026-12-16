<?php

namespace App\Models\Accounting;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PettyCashFund extends Model
{
    protected $fillable = ['code', 'name', 'custodian_user_id', 'gl_account_id', 'imprest_limit', 'current_balance', 'is_active'];

    protected $casts = ['imprest_limit' => 'decimal:2', 'current_balance' => 'decimal:2', 'is_active' => 'boolean'];

    public function custodian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'custodian_user_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(PettyCashTransaction::class);
    }
}
