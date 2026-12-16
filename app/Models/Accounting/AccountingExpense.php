<?php

namespace App\Models\Accounting;

use App\Models\Department;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountingExpense extends Model
{
    protected $fillable = [
        'expense_number', 'expense_category_id', 'department_id', 'cost_center_id',
        'accounting_supplier_id', 'employee_user_id', 'expense_date', 'amount',
        'tax_amount', 'description', 'status', 'journal_entry_id', 'created_by', 'approved_by',
    ];

    protected $casts = [
        'expense_date' => 'date',
        'amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}
