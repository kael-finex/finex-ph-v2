<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeProfile extends Model
{
    protected $fillable = [
        'user_id',
        'employee_code',
        'display_title',
        'work_phone',
        'hired_at',
        'avatar_path',
        'avatar_mime',
        'avatar_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'hired_at' => 'date',
            'avatar_updated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
