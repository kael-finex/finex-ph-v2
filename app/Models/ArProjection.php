<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ArProjection extends Model
{
    protected $fillable = [
        'projection_no', 'cycle_day', 'cycle_month', 'projection_date',
        'deposit_date', 'status', 'prepared_by', 'countersigned_by', 'countersigned_at',
    ];

    protected function casts(): array
    {
        return [
            'projection_date' => 'date',
            'deposit_date' => 'date',
            'countersigned_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $proj): void {
            if (empty($proj->projection_no)) {
                $proj->projection_no = 'ARP-'.now()->format('Ymd').'-'.strtoupper(Str::random(4));
            }
        });
    }

    public function items(): HasMany
    {
        return $this->hasMany(ArProjectionItem::class);
    }
}
