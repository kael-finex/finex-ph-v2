<?php

namespace App\Models\Accounting;

use Illuminate\Database\Eloquent\Model;

class PaymentAllocation extends Model
{
    protected $fillable = ['accounting_payment_id', 'allocatable_type', 'allocatable_id', 'allocated_amount'];

    protected $casts = ['allocated_amount' => 'decimal:2'];
}
