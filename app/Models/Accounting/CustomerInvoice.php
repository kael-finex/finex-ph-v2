<?php

namespace App\Models\Accounting;

use App\Models\Department;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerInvoice extends Model
{
    protected $fillable = [
        'invoice_number', 'accounting_customer_id', 'loan_account_id', 'department_id',
        'invoice_date', 'due_date', 'status', 'subtotal', 'discount_amount', 'tax_amount',
        'withholding_tax_amount', 'total_amount', 'paid_amount', 'balance_due', 'notes',
        'journal_entry_id', 'created_by', 'approved_by', 'approved_at',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'due_date' => 'date',
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'withholding_tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'balance_due' => 'decimal:2',
        'approved_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(AccountingCustomer::class, 'accounting_customer_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(CustomerInvoiceLine::class);
    }
}
