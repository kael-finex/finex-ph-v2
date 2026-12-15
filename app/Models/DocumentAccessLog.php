<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentAccessLog extends Model
{
    public $timestamps = false;

    protected $fillable = ['document_id', 'user_id', 'action', 'ip_address', 'accessed_at'];

    protected function casts(): array
    {
        return ['accessed_at' => 'datetime'];
    }
}
