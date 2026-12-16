<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationChecklistItem extends Model
{
    protected $fillable = [
        'applicability_status', 'pack_group', 'is_provisional', 'is_superseded',
        'loan_application_id', 'requirement_catalog_item_id', 'requirement_level',
        'status', 'document_id', 'reviewed_by', 'reviewed_at', 'notes',
    ];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime', 'is_provisional' => 'boolean', 'is_superseded' => 'boolean'];
    }

    public function catalogItem(): BelongsTo
    {
        return $this->belongsTo(RequirementCatalogItem::class, 'requirement_catalog_item_id');
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'document_id');
    }
}
