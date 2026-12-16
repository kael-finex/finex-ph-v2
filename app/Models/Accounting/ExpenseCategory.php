<?php

namespace App\Models\Accounting;

use Illuminate\Database\Eloquent\Model;

class ExpenseCategory extends Model
{
    protected $fillable = ['code', 'name', 'expense_account_id', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];
}
