<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkflowSlaEvent extends Model
{
    public $timestamps = false;

    protected $fillable = ['sla_instance_id', 'event_type', 'occurred_at', 'metadata'];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'metadata' => 'array',
        ];
    }
}
