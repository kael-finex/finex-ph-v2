<?php

namespace App\Models\Accounting;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinancialForecast extends Model
{
    protected $fillable = [
        'forecast_code', 'name', 'scenario', 'horizon',
        'start_date', 'end_date', 'assumptions', 'is_projection', 'created_by',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_projection' => 'boolean',
    ];

    public function lines(): HasMany
    {
        return $this->hasMany(FinancialForecastLine::class);
    }
}
