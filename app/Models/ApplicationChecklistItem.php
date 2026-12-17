<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationChecklistItem extends Model
{
    protected $fillable = [
        'loan_application_id', 'requirement_catalog_item_id', 'requirement_level',
        'status', 'document_id', 'issued_at', 'expires_at', 'reviewed_by', 'reviewed_at', 'notes',
        'return_reason', 'returned_at',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'date',
            'expires_at' => 'date',
            'reviewed_at' => 'datetime',
            'returned_at' => 'datetime',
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
