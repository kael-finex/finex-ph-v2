<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class Position extends Model
{
    protected $fillable = [
        'department_id',
        'code',
        'title',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (self $position): void {
            if ($position->memberships()->exists()) {
                throw new LogicException('Cannot delete position with active or historical memberships.');
            }
        });
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(DepartmentMembership::class);
    }
}
