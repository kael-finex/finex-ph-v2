<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IndustryRequirementMapping extends Model
{
    protected $fillable = [
        'industry_id',
        'template_id',
        'requirement_catalog_item_id',
        'pack_group',
        'requirement_level',
        'approval_status',
        'responsible_role',
        'sort_order',
    ];

    public function industry(): BelongsTo
    {
        return $this->belongsTo(Industry::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(IndustryChecklistTemplate::class, 'template_id');
    }

    public function requirementItem(): BelongsTo
    {
        return $this->belongsTo(RequirementCatalogItem::class, 'requirement_catalog_item_id');
    }
}
