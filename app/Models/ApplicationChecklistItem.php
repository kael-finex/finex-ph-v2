<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationChecklistItem extends Model
{
    protected $fillable = [
        'loan_application_id', 'requirement_catalog_item_id', 'requirement_level',
        'is_required_for_approval', 'status', 'document_id', 'reviewed_by', 'reviewed_at', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_required_for_approval' => 'boolean',
            'reviewed_at' => 'datetime',
        ];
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
