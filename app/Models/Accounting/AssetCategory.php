<?php

namespace App\Models\Accounting;

use Illuminate\Database\Eloquent\Model;

class AssetCategory extends Model
{
    protected $fillable = [
        'code', 'name', 'default_useful_life_months', 'depreciation_method',
        'asset_account_id', 'accumulated_dep_account_id', 'dep_expense_account_id',
    ];
}
