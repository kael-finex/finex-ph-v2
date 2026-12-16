<?php

namespace App\Models\Accounting;

use App\Models\ChartOfAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankAccount extends Model
{
    protected $fillable = [
        'account_code', 'bank_name', 'account_name', 'account_number_encrypted',
        'account_number_masked', 'currency', 'gl_account_id', 'opening_balance',
        'book_balance', 'available_balance', 'is_active',
    ];

    protected $hidden = ['account_number_encrypted'];

    protected $casts = [
        'account_number_encrypted' => 'encrypted',
        'opening_balance' => 'decimal:2',
        'book_balance' => 'decimal:2',
        'available_balance' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function glAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'gl_account_id');
    }
}
