<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkflowDocumentRequirement extends Model
{
    protected $fillable = ['workflow_version_id', 'workflow_step_id', 'document_type_id', 'is_mandatory'];

    protected function casts(): array
    {
        return ['is_mandatory' => 'boolean'];
    }

    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class);
    }
}
