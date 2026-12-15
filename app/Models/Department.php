<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class Department extends Model
{
    protected $fillable = [
        'code',
        'name',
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
        static::deleting(function (self $department): void {
            if (
                $department->positions()->exists()
                || $department->memberships()->exists()
                || $department->assignmentHistories()->exists()
            ) {
                throw new LogicException('Cannot delete department with dependent records.');
            }
        });
    }

    public function positions(): HasMany
    {
        return $this->hasMany(Position::class);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(DepartmentMembership::class);
    }

    public function assignmentHistories(): HasMany
    {
        return $this->hasMany(DepartmentAssignmentHistory::class);
    }
}
