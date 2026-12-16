<?php

namespace App\Models\Accounting;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BankStatementImport extends Model
{
    protected $fillable = ['bank_account_id', 'filename', 'file_hash', 'statement_from', 'statement_to', 'line_count', 'imported_by'];

    protected $casts = ['statement_from' => 'date', 'statement_to' => 'date'];

    public function lines(): HasMany
    {
        return $this->hasMany(BankStatementLine::class);
    }
}
