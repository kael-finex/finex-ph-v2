<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DepartmentAssignmentHistory extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'department_id',
        'position_id',
        'acted_by',
        'action',
        'is_primary',
        'remarks',
        'acted_at',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'acted_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acted_by');
    }
}
