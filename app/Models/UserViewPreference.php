<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserViewPreference extends Model
{
    protected $fillable = ['user_id', 'module_key', 'default_view', 'group_by', 'collapsed_columns'];

    protected function casts(): array
    {
        return ['collapsed_columns' => 'array'];
    }
}
