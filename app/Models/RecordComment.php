<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecordComment extends Model
{
    protected $fillable = ['commentable_type', 'commentable_id', 'author_id', 'body', 'is_system_generated', 'mentions'];

    protected function casts(): array
    {
        return [
            'is_system_generated' => 'boolean',
            'mentions' => 'array',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
