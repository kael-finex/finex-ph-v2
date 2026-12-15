<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SavedFilter extends Model
{
    protected $fillable = ['user_id', 'module_key', 'name', 'filter_payload', 'is_favorite', 'is_shared'];

    protected function casts(): array
    {
        return [
            'filter_payload' => 'array',
            'is_favorite' => 'boolean',
            'is_shared' => 'boolean',
        ];
    }
}
