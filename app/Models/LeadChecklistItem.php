<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadChecklistItem extends Model
{
    protected $fillable = [
        'applicability_status',
        'lead_id',
        'template_id',
        'requirement_catalog_item_id',
        'item_code',
        'title',
        'pack_group',
        'requirement_level',
        'is_provisional',
        'status',
        'is_superseded',
        'document_id',
        'received_by',
        'received_at',
        'verified_by',
        'verified_at',
        'remarks',
    ];

    protected $casts = [
        'is_provisional' => 'boolean',
        'is_superseded' => 'boolean',
        'received_at' => 'datetime',
        'verified_at' => 'datetime',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
