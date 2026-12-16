<?php

namespace App\Models\Accounting;

use Illuminate\Database\Eloquent\Model;

class FinancialForecastLine extends Model
{
    protected $fillable = [
        'financial_forecast_id', 'period_label', 'expected_collections',
        'expected_disbursements', 'expected_supplier_payments', 'expected_operating_expenses',
        'expected_tax_payments', 'projected_revenue', 'projected_net_cash_flow',
    ];

    protected $casts = [
        'expected_collections' => 'decimal:2',
        'expected_disbursements' => 'decimal:2',
        'expected_supplier_payments' => 'decimal:2',
        'expected_operating_expenses' => 'decimal:2',
        'expected_tax_payments' => 'decimal:2',
        'projected_revenue' => 'decimal:2',
        'projected_net_cash_flow' => 'decimal:2',
    ];
}
