<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RequirementCatalogItem extends Model
{
    protected $fillable = [
        'item_code', 'pack_group', 'title', 'default_requirement_level',
        'cad_review_status', 'cad_review_notes', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
