<?php

namespace App\Models\Accounting;

use Illuminate\Database\Eloquent\Model;

class AccountingSetting extends Model
{
    protected $fillable = ['key', 'group', 'value', 'value_type', 'config_status', 'updated_by'];
}
