<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Document extends Model
{
    protected $fillable = [
        'uuid', 'reference_no', 'document_type_id', 'subject_type', 'subject_id',
        'workflow_instance_id', 'requirement_uuid', 'checklist_item_id', 'title', 'display_name', 'status', 'current_version_no',
        'physical_custody_location', 'uploaded_by', 'archived_at', 'archived_by', 'virtual_folder_id',
    ];

    protected $casts = [
        'archived_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $doc): void {
            if (empty($doc->uuid)) {
                $doc->uuid = (string) Str::uuid();
            }
            if (empty($doc->reference_no)) {
                $doc->reference_no = 'DOC-'.strtoupper(Str::random(8));
            }
        });
    }

    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class);
    }

    public function workflowInstance(): BelongsTo
    {
        return $this->belongsTo(WorkflowInstance::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(DocumentVersion::class)->orderByDesc('version_no');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(DocumentReview::class)->orderByDesc('reviewed_at');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function stars(): HasMany
    {
        return $this->hasMany(DocumentStar::class);
    }

    public function shares(): HasMany
    {
        return $this->hasMany(DocumentShare::class)->whereNull('revoked_at');
    }

    public function virtualFolder(): BelongsTo
    {
        return $this->belongsTo(DocumentFolder::class, 'virtual_folder_id');
    }
}
