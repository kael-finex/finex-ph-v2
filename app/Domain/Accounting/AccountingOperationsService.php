<?php

namespace App\Domain\Accounting;

use App\Domain\Audit\AuditLogger;
use App\Models\Accounting\AccountingPayment;
use App\Models\Accounting\AccountingPeriod;
use App\Models\Accounting\AccountingPostingRule;
use App\Models\Accounting\BankAccount;
use App\Models\Accounting\BankTransaction;
use App\Models\Accounting\CashAccount;
use App\Models\Accounting\CreditNote;
use App\Models\Accounting\CustomerInvoice;
use App\Models\Accounting\CustomerInvoiceLine;
use App\Models\Accounting\DebitNote;
use App\Models\Accounting\DepreciationSchedule;
use App\Models\Accounting\FixedAsset;
use App\Models\Accounting\InternalTransfer;
use App\Models\Accounting\PaymentAllocation;
use App\Models\Accounting\SupplierBill;
use App\Models\Accounting\SupplierBillLine;
use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;

class AccountingOperationsService
{
    public function __construct(
        private readonly AccountingEngineService $engine,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function createCustomerInvoice(array $data, array $lines, User $actor): CustomerInvoice
    {
        if (count($lines) === 0) {
            throw new InvalidArgumentException('Invoice requires at least one line item.');
        }

        return DB::transaction(function () use ($data, $lines, $actor): CustomerInvoice {
            $subtotal = Money::zero();
            $taxTotal = Money::zero();
            $computedLines = [];

            foreach ($lines as $l) {
                $qty = (float) ($l['quantity'] ?? 1);
                $unit = Money::fromDecimal($l['unit_price']);
                $lineNet = Money::fromCentavos((int) round($qty * $unit->centavos()));
                $taxRate = (float) ($l['tax_rate'] ?? 0);
                $lineTax = Money::fromCentavos((int) round($lineNet->centavos() * ($taxRate / 100)));
                $lineTotal = $lineNet->add($lineTax);

                $subtotal = $subtotal->add($lineNet);
                $taxTotal = $taxTotal->add($lineTax);

                $computedLines[] = [
                    'chart_of_account_id' => (int) $l['chart_of_account_id'],
                    'description' => $l['description'],
                    'quantity' => number_format($qty, 2, '.', ''),
                    'unit_price' => $unit->toDecimal(),
                    'discount_amount' => '0.00',
                    'tax_rate' => number_format($taxRate, 2, '.', ''),
                    'tax_amount' => $lineTax->toDecimal(),
                    'line_total' => $lineTotal->toDecimal(),
                ];
            }

            $total = $subtotal->add($taxTotal);

            $invoice = CustomerInvoice::query()->create([
                'invoice_number' => $data['invoice_number'] ?? ('INV-'.now('Asia/Manila')->format('Ymd').'-'.strtoupper(Str::random(5))),
                'accounting_customer_id' => (int) $data['accounting_customer_id'],
                'department_id' => $data['department_id'] ?? null,
                'invoice_date' => $data['invoice_date'],
                'due_date' => $data['due_date'],
                'status' => 'draft',
                'subtotal' => $subtotal->toDecimal(),
                'discount_amount' => '0.00',
                'tax_amount' => $taxTotal->toDecimal(),
                'withholding_tax_amount' => '0.00',
                'total_amount' => $total->toDecimal(),
                'paid_amount' => '0.00',
                'balance_due' => $total->toDecimal(),
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            foreach ($computedLines as $cl) {
                CustomerInvoiceLine::query()->create([
                    'customer_invoice_id' => $invoice->id,
                    ...$cl,
                ]);
            }

            $this->auditLogger->log('accounting.invoice.created', CustomerInvoice::class, $invoice->id, null, [
                'invoice_number' => $invoice->invoice_number,
                'total_amount' => $invoice->total_amount,
            ], $actor);

            return $invoice->fresh('lines', 'customer');
        });
    }

    public function approveCustomerInvoice(CustomerInvoice $invoice, User $actor): CustomerInvoice
    {
        if ((int) $invoice->created_by === (int) $actor->id) {
            throw new LogicException('Segregation of duties: invoice creator cannot approve their own invoice.');
        }

        return DB::transaction(function () use ($invoice, $actor): CustomerInvoice {
            $locked = CustomerInvoice::query()->whereKey($invoice->id)->lockForUpdate()->with('lines', 'customer')->firstOrFail();
            if (! in_array($locked->status, ['draft', 'for_review'], true)) {
                throw new InvalidArgumentException("Invoice [{$locked->invoice_number}] cannot be approved from [{$locked->status}].");
            }

            $arAccount = $locked->customer?->receivable_account_id
                ? ChartOfAccount::query()->find($locked->customer->receivable_account_id)
                : ChartOfAccount::query()->where('account_code', '1130')->first();

            $jeId = null;
            if ($arAccount && $locked->lines->isNotEmpty()) {
                $jeLines = [
                    ['chart_of_account_id' => $arAccount->id, 'debit_amount' => $locked->total_amount, 'memo' => $locked->invoice_number],
                ];
                foreach ($locked->lines as $line) {
                    $jeLines[] = [
                        'chart_of_account_id' => $line->chart_of_account_id,
                        'credit_amount' => $line->line_total,
                        'memo' => $line->description,
                    ];
                }
                $je = $this->engine->createJournalEntry([
                    'journal_type' => 'sales',
                    'entry_date' => $locked->invoice_date->toDateString(),
                    'reference_number' => $locked->invoice_number,
                    'source_module' => 'receivables',
                    'source_type' => CustomerInvoice::class,
                    'source_id' => $locked->id,
                    'department_id' => $locked->department_id,
                    'description' => "Customer Invoice {$locked->invoice_number}",
                    'idempotency_key' => "inv-post-{$locked->id}",
                ], $jeLines, $actor);
                $je = $this->engine->postDirectly($je, $actor, enforceMakerChecker: false);
                $jeId = $je->id;
            }

            $locked->update([
                'status' => 'approved',
                'approved_by' => $actor->id,
                'approved_at' => now(),
                'journal_entry_id' => $jeId,
            ]);

            $this->auditLogger->log('accounting.invoice.approved', CustomerInvoice::class, $locked->id, null, ['status' => 'approved'], $actor);

            return $locked->fresh('lines', 'customer');
        });
    }

    public function updateDraftCustomerInvoice(CustomerInvoice $invoice, array $data, User $actor): CustomerInvoice
    {
        if ($invoice->status !== 'draft') {
            throw new InvalidArgumentException('Only draft invoices can be edited after creation.');
        }

        return DB::transaction(function () use ($invoice, $data, $actor): CustomerInvoice {
            $locked = CustomerInvoice::query()->whereKey($invoice->id)->lockForUpdate()->with('lines')->firstOrFail();
            if (! in_array($locked->status, ['approved', 'for_payment', 'partially_paid'], true)) {
                throw new InvalidArgumentException('Credit notes require an approved or payable invoice.');
            }
            $line = $locked->lines->first();
            if (! $line) {
                throw new InvalidArgumentException('Invoice has no editable line item.');
            }
            $qty = (float) $data['quantity'];
            $unit = Money::fromDecimal($data['unit_price']);
            $subtotal = Money::fromCentavos((int) round($qty * $unit->centavos()));
            $tax = Money::fromCentavos((int) round($subtotal->centavos() * ((float) ($data['tax_rate'] ?? 0) / 100)));
            $total = $subtotal->add($tax);
            $before = $locked->only(['invoice_date', 'due_date', 'total_amount']);
            $locked->update(['invoice_date' => $data['invoice_date'], 'due_date' => $data['due_date'], 'subtotal' => $subtotal->toDecimal(), 'tax_amount' => $tax->toDecimal(), 'total_amount' => $total->toDecimal(), 'balance_due' => $total->toDecimal()]);
            $line->update(['description' => $data['description'], 'quantity' => number_format($qty, 2, '.', ''), 'unit_price' => $unit->toDecimal(), 'tax_rate' => number_format((float) ($data['tax_rate'] ?? 0), 2, '.', ''), 'tax_amount' => $tax->toDecimal(), 'line_total' => $total->toDecimal()]);
            $this->auditLogger->log('accounting.invoice.updated', CustomerInvoice::class, $locked->id, $before, $locked->only(array_keys($before)), $actor);

            return $locked->fresh('lines', 'customer');
        });
    }

    public function cancelCustomerInvoice(CustomerInvoice $invoice, string $reason, User $actor): CustomerInvoice
    {
        if ($invoice->status === 'void') {
            throw new InvalidArgumentException('Invoice is already cancelled.');
        }
        if ((float) $invoice->paid_amount > 0) {
            throw new InvalidArgumentException('An invoice with payments cannot be cancelled; issue an authorized credit note or reverse the payment.');
        }

        return DB::transaction(function () use ($invoice, $reason, $actor): CustomerInvoice {
            $locked = CustomerInvoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            if ($locked->journal_entry_id) {
                $this->engine->reverseJournalEntry(JournalEntry::query()->findOrFail($locked->journal_entry_id), $reason, $actor);
            }
            $before = $locked->status;
            $locked->update(['status' => 'void', 'balance_due' => '0.00']);
            $this->auditLogger->log('accounting.invoice.cancelled', CustomerInvoice::class, $locked->id, ['status' => $before], ['status' => 'void', 'reason' => $reason], $actor);

            return $locked->fresh('lines', 'customer');
        });
    }

    public function createCreditNote(CustomerInvoice $invoice, array $data, User $actor): CreditNote
    {
        $amount = Money::fromDecimal($data['amount']);

        return DB::transaction(function () use ($invoice, $data, $amount, $actor): CreditNote {
            $locked = CustomerInvoice::query()->whereKey($invoice->id)->lockForUpdate()->with('lines')->firstOrFail();
            $balance = Money::fromDecimal((string) $locked->balance_due);
            if ($amount->isNegative() || $amount->isZero() || $amount->centavos() > $balance->centavos()) {
                throw new InvalidArgumentException('Credit note must be positive and cannot exceed the invoice balance.');
            }
            $lineAccount = $locked->lines->first()?->chart_of_account_id;
            $ar = ChartOfAccount::query()->where('account_code', '1130')->firstOrFail();
            $je = $this->engine->createJournalEntry(['entry_date' => $data['note_date'], 'journal_type' => 'sales', 'reference_number' => 'CN-'.$locked->invoice_number, 'source_module' => 'receivables', 'source_type' => CreditNote::class, 'description' => 'Credit note for '.$locked->invoice_number, 'idempotency_key' => 'credit-note-'.$locked->id.'-'.($data['idempotency_key'] ?? (string) Str::uuid())], [['chart_of_account_id' => $lineAccount, 'debit_amount' => $amount->toDecimal(), 'credit_amount' => 0], ['chart_of_account_id' => $ar->id, 'debit_amount' => 0, 'credit_amount' => $amount->toDecimal()]], $actor);
            $je = $this->engine->postDirectly($je, $actor, enforceMakerChecker: false);
            $note = CreditNote::query()->create(['credit_note_number' => 'CN-'.now('Asia/Manila')->format('Ymd').'-'.strtoupper(Str::random(5)), 'customer_invoice_id' => $locked->id, 'accounting_customer_id' => $locked->accounting_customer_id, 'note_date' => $data['note_date'], 'amount' => $amount->toDecimal(), 'reason' => $data['reason'], 'status' => 'posted', 'journal_entry_id' => $je->id, 'created_by' => $actor->id]);
            $locked->update(['balance_due' => $balance->subtract($amount)->toDecimal(), 'status' => $balance->centavos() === $amount->centavos() ? 'paid' : 'partially_paid']);
            $this->auditLogger->log('accounting.credit_note.posted', CreditNote::class, $note->id, null, ['amount' => $note->amount, 'invoice_id' => $locked->id], $actor);

            return $note;
        });
    }

    public function createSupplierBill(array $data, array $lines, User $actor): SupplierBill
    {
        if (count($lines) === 0) {
            throw new InvalidArgumentException('Supplier bill requires at least one line item.');
        }

        if (! empty($data['supplier_invoice_no'])) {
            $dup = SupplierBill::query()
                ->where('accounting_supplier_id', (int) $data['accounting_supplier_id'])
                ->where('supplier_invoice_no', $data['supplier_invoice_no'])
                ->exists();
            if ($dup) {
                throw new InvalidArgumentException('Duplicate supplier invoice detected for this supplier.');
            }
        }

        return DB::transaction(function () use ($data, $lines, $actor): SupplierBill {
            $subtotal = Money::zero();
            $taxTotal = Money::zero();
            $ewtTotal = Money::zero();
            $computedLines = [];

            foreach ($lines as $l) {
                $qty = (float) ($l['quantity'] ?? 1);
                $unit = Money::fromDecimal($l['unit_price']);
                $lineNet = Money::fromCentavos((int) round($qty * $unit->centavos()));
                $taxRate = (float) ($l['tax_rate'] ?? 0);
                $ewtRate = (float) ($l['ewt_rate'] ?? 0);
                $lineTax = Money::fromCentavos((int) round($lineNet->centavos() * ($taxRate / 100)));
                $lineEwt = Money::fromCentavos((int) round($lineNet->centavos() * ($ewtRate / 100)));
                $lineTotal = $lineNet->add($lineTax);

                $subtotal = $subtotal->add($lineNet);
                $taxTotal = $taxTotal->add($lineTax);
                $ewtTotal = $ewtTotal->add($lineEwt);

                $computedLines[] = [
                    'chart_of_account_id' => (int) $l['chart_of_account_id'],
                    'description' => $l['description'],
                    'quantity' => number_format($qty, 2, '.', ''),
                    'unit_price' => $unit->toDecimal(),
                    'tax_rate' => number_format($taxRate, 2, '.', ''),
                    'tax_amount' => $lineTax->toDecimal(),
                    'ewt_rate' => number_format($ewtRate, 2, '.', ''),
                    'ewt_amount' => $lineEwt->toDecimal(),
                    'line_total' => $lineTotal->toDecimal(),
                ];
            }

            $total = $subtotal->add($taxTotal)->subtract($ewtTotal);

            $bill = SupplierBill::query()->create([
                'bill_number' => $data['bill_number'] ?? ('BILL-'.now('Asia/Manila')->format('Ymd').'-'.strtoupper(Str::random(5))),
                'supplier_invoice_no' => $data['supplier_invoice_no'] ?? null,
                'accounting_supplier_id' => (int) $data['accounting_supplier_id'],
                'department_id' => $data['department_id'] ?? null,
                'bill_date' => $data['bill_date'],
                'due_date' => $data['due_date'],
                'status' => 'draft',
                'subtotal' => $subtotal->toDecimal(),
                'tax_amount' => $taxTotal->toDecimal(),
                'withholding_tax_amount' => $ewtTotal->toDecimal(),
                'total_amount' => $total->toDecimal(),
                'paid_amount' => '0.00',
                'balance_due' => $total->toDecimal(),
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            foreach ($computedLines as $cl) {
                SupplierBillLine::query()->create([
                    'supplier_bill_id' => $bill->id,
                    ...$cl,
                ]);
            }

            $this->auditLogger->log('accounting.bill.created', SupplierBill::class, $bill->id, null, [
                'bill_number' => $bill->bill_number,
                'total_amount' => $bill->total_amount,
            ], $actor);

            return $bill->fresh('lines', 'supplier');
        });
    }

    public function approveSupplierBill(SupplierBill $bill, User $actor): SupplierBill
    {
        if ((int) $bill->created_by === (int) $actor->id) {
            throw new LogicException('Segregation of duties: bill creator cannot approve their own bill.');
        }

        return DB::transaction(function () use ($bill, $actor): SupplierBill {
            $locked = SupplierBill::query()->whereKey($bill->id)->lockForUpdate()->with('lines', 'supplier')->firstOrFail();
            if (! in_array($locked->status, ['draft', 'for_review'], true)) {
                throw new InvalidArgumentException("Supplier bill [{$locked->bill_number}] cannot be approved from [{$locked->status}].");
            }

            $apAccount = $locked->supplier?->payable_account_id
                ? ChartOfAccount::query()->find($locked->supplier->payable_account_id)
                : ChartOfAccount::query()->where('account_code', '2010')->first();

            $jeId = null;
            if ($apAccount && $locked->lines->isNotEmpty()) {
                $jeLines = [];
                foreach ($locked->lines as $line) {
                    $jeLines[] = [
                        'chart_of_account_id' => $line->chart_of_account_id,
                        'debit_amount' => Money::fromDecimal((string) $line->line_total)->subtract(Money::fromDecimal((string) $line->tax_amount))->toDecimal(),
                        'memo' => $line->description,
                    ];
                }
                if ((float) $locked->tax_amount > 0) {
                    $vat = ChartOfAccount::query()->where('account_code', '1210')->firstOrFail();
                    $jeLines[] = ['chart_of_account_id' => $vat->id, 'debit_amount' => $locked->tax_amount, 'memo' => 'Input VAT'];
                }
                if ((float) $locked->withholding_tax_amount > 0) {
                    $ewt = ChartOfAccount::query()->where('account_code', '2120')->firstOrFail();
                    $jeLines[] = ['chart_of_account_id' => $ewt->id, 'credit_amount' => $locked->withholding_tax_amount, 'memo' => 'Withholding tax payable'];
                }
                $jeLines[] = [
                    'chart_of_account_id' => $apAccount->id,
                    'credit_amount' => $locked->total_amount,
                    'memo' => $locked->bill_number,
                ];
                $je = $this->engine->createJournalEntry([
                    'journal_type' => 'purchase',
                    'entry_date' => $locked->bill_date->toDateString(),
                    'reference_number' => $locked->bill_number,
                    'source_module' => 'payables',
                    'source_type' => SupplierBill::class,
                    'source_id' => $locked->id,
                    'department_id' => $locked->department_id,
                    'description' => "Supplier Bill {$locked->bill_number}",
                    'idempotency_key' => "bill-post-{$locked->id}",
                ], $jeLines, $actor);
                $je = $this->engine->postDirectly($je, $actor, enforceMakerChecker: false);
                $jeId = $je->id;
            }

            $locked->update([
                'status' => 'for_payment',
                'approved_by' => $actor->id,
                'approved_at' => now(),
                'journal_entry_id' => $jeId,
            ]);

            $this->auditLogger->log('accounting.bill.approved', SupplierBill::class, $locked->id, null, ['status' => 'for_payment'], $actor);

            return $locked->fresh('lines', 'supplier');
        });
    }

    public function updateDraftSupplierBill(SupplierBill $bill, array $data, User $actor): SupplierBill
    {
        if ($bill->status !== 'draft') {
            throw new InvalidArgumentException('Only draft supplier bills can be edited after creation.');
        }

        return DB::transaction(function () use ($bill, $data, $actor): SupplierBill {
            $locked = SupplierBill::query()->whereKey($bill->id)->lockForUpdate()->with('lines')->firstOrFail();
            $line = $locked->lines->first();
            if (! $line) {
                throw new InvalidArgumentException('Supplier bill has no editable line item.');
            }
            $qty = (float) $data['quantity'];
            $unit = Money::fromDecimal($data['unit_price']);
            $subtotal = Money::fromCentavos((int) round($qty * $unit->centavos()));
            $tax = Money::fromCentavos((int) round($subtotal->centavos() * ((float) ($data['tax_rate'] ?? 0) / 100)));
            $total = $subtotal->add($tax);
            $before = $locked->only(['bill_date', 'due_date', 'total_amount']);
            $locked->update(['bill_date' => $data['bill_date'], 'due_date' => $data['due_date'], 'supplier_invoice_no' => $data['supplier_invoice_no'] ?? $locked->supplier_invoice_no, 'subtotal' => $subtotal->toDecimal(), 'tax_amount' => $tax->toDecimal(), 'total_amount' => $total->toDecimal(), 'balance_due' => $total->toDecimal()]);
            $line->update(['description' => $data['description'], 'quantity' => number_format($qty, 2, '.', ''), 'unit_price' => $unit->toDecimal(), 'tax_rate' => number_format((float) ($data['tax_rate'] ?? 0), 2, '.', ''), 'tax_amount' => $tax->toDecimal(), 'line_total' => $total->toDecimal()]);
            $this->auditLogger->log('accounting.bill.updated', SupplierBill::class, $locked->id, $before, $locked->only(array_keys($before)), $actor);

            return $locked->fresh('lines', 'supplier');
        });
    }

    public function cancelSupplierBill(SupplierBill $bill, string $reason, User $actor): SupplierBill
    {
        if ($bill->status === 'cancelled' || (float) $bill->paid_amount > 0) {
            throw new InvalidArgumentException('This bill cannot be cancelled after payment or prior cancellation.');
        }

        return DB::transaction(function () use ($bill, $reason, $actor): SupplierBill {
            $locked = SupplierBill::query()->whereKey($bill->id)->lockForUpdate()->firstOrFail();
            if ($locked->journal_entry_id) {
                $this->engine->reverseJournalEntry(JournalEntry::query()->findOrFail($locked->journal_entry_id), $reason, $actor);
            }
            $before = $locked->status;
            $locked->update(['status' => 'cancelled', 'balance_due' => '0.00']);
            $this->auditLogger->log('accounting.bill.cancelled', SupplierBill::class, $locked->id, ['status' => $before], ['status' => 'cancelled', 'reason' => $reason], $actor);

            return $locked->fresh('lines', 'supplier');
        });
    }

    public function createDebitNote(SupplierBill $bill, array $data, User $actor): DebitNote
    {
        $amount = Money::fromDecimal($data['amount']);

        return DB::transaction(function () use ($bill, $data, $amount, $actor): DebitNote {
            $locked = SupplierBill::query()->whereKey($bill->id)->lockForUpdate()->with('lines')->firstOrFail();
            $balance = Money::fromDecimal((string) $locked->balance_due);
            if ($amount->isNegative() || $amount->isZero() || $amount->centavos() > $balance->centavos()) {
                throw new InvalidArgumentException('Debit note must be positive and cannot exceed the bill balance.');
            }
            $expense = $locked->lines->first()?->chart_of_account_id;
            $ap = ChartOfAccount::query()->where('account_code', '2010')->firstOrFail();
            $je = $this->engine->createJournalEntry(['entry_date' => $data['note_date'], 'journal_type' => 'purchase', 'reference_number' => 'DN-'.$locked->bill_number, 'source_module' => 'payables', 'source_type' => DebitNote::class, 'description' => 'Debit note for '.$locked->bill_number, 'idempotency_key' => 'debit-note-'.$locked->id.'-'.sha1($amount->toDecimal().$data['reason'])], [['chart_of_account_id' => $ap->id, 'debit_amount' => $amount->toDecimal(), 'credit_amount' => 0], ['chart_of_account_id' => $expense, 'debit_amount' => 0, 'credit_amount' => $amount->toDecimal()]], $actor);
            $je = $this->engine->postDirectly($je, $actor, enforceMakerChecker: false);
            $note = DebitNote::query()->create(['debit_note_number' => 'DN-'.now('Asia/Manila')->format('Ymd').'-'.strtoupper(Str::random(5)), 'supplier_bill_id' => $locked->id, 'accounting_supplier_id' => $locked->accounting_supplier_id, 'note_date' => $data['note_date'], 'amount' => $amount->toDecimal(), 'reason' => $data['reason'], 'status' => 'posted', 'journal_entry_id' => $je->id, 'created_by' => $actor->id]);
            $locked->update(['balance_due' => $balance->subtract($amount)->toDecimal(), 'status' => $balance->centavos() === $amount->centavos() ? 'paid' : 'partially_paid']);
            $this->auditLogger->log('accounting.debit_note.posted', DebitNote::class, $note->id, null, ['amount' => $note->amount, 'bill_id' => $locked->id], $actor);

            return $note;
        });
    }

    public function recordPayment(array $data, User $actor): AccountingPayment
    {
        if (! empty($data['idempotency_key'])) {
            $existing = AccountingPayment::query()->where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                $allocation = $existing->allocations()->first();
                if ($existing->direction !== $data['direction']
                    || $existing->payment_category !== $data['payment_category']
                    || $existing->payment_date->toDateString() !== $data['payment_date']
                    || ! Money::fromDecimal((string) $existing->amount)->equals(Money::fromDecimal((string) $data['amount']))
                    || (int) ($existing->bank_account_id ?? 0) !== (int) ($data['bank_account_id'] ?? 0)
                    || (string) ($allocation?->allocatable_type ?? '') !== (string) ($data['allocatable_type'] ?? '')
                    || (int) ($allocation?->allocatable_id ?? 0) !== (int) ($data['allocatable_id'] ?? 0)) {
                    throw new InvalidArgumentException('Idempotency key was already used for a different payment.');
                }

                return $existing;
            }
        }

        $amount = Money::fromDecimal($data['amount']);
        if (! $amount->isPositive()) {
            throw new InvalidArgumentException('Payment amount must be positive.');
        }
        if (empty($data['bank_account_id']) === empty($data['cash_account_id'])) {
            throw new InvalidArgumentException('Select exactly one bank or cash account for the payment.');
        }

        return DB::transaction(function () use ($data, $amount, $actor): AccountingPayment {
            $direction = $data['direction']; // inflow | outflow
            $allocationType = $data['allocatable_type'] ?? ($data['allocations'][0]['allocatable_type'] ?? null);
            $eventCode = $allocationType === 'customer_invoice'
                ? 'customer_invoice_payment'
                : ($allocationType === 'supplier_bill' ? 'supplier_bill_payment' : (($data['payment_category'] ?? null) === 'unapplied_receipt' ? 'unapplied_receipt' : null));
            if ($eventCode === null) {
                throw new LogicException('A payment must be allocated to an approved invoice or supplier bill posting workflow.');
            }
            $rule = AccountingPostingRule::query()->where('event_code', $eventCode)->where('is_active', true)->first();
            if (! $rule || $rule->config_status !== 'approved' || ! $rule->debit_account_id || ! $rule->credit_account_id) {
                throw new LogicException("Approved posting rule [{$eventCode}] is required before recording this payment.");
            }
            $payment = AccountingPayment::query()->create([
                'payment_number' => $data['payment_number'] ?? ('PAY-'.now('Asia/Manila')->format('Ymd').'-'.strtoupper(Str::random(5))),
                'direction' => $direction,
                'payment_category' => $data['payment_category'],
                'counterparty_type' => $data['counterparty_type'] ?? null,
                'counterparty_id' => $data['counterparty_id'] ?? null,
                'counterparty_name' => $data['counterparty_name'] ?? null,
                'payment_date' => $data['payment_date'],
                'payment_method' => $data['payment_method'] ?? 'bank_transfer',
                'bank_account_id' => $data['bank_account_id'] ?? null,
                'cash_account_id' => $data['cash_account_id'] ?? null,
                'amount' => $amount->toDecimal(),
                'reference_no' => $data['reference_no'] ?? null,
                'status' => 'posted',
                'is_internal_transfer' => false,
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'created_by' => $actor->id,
                'released_by' => $direction === 'outflow' ? $actor->id : null,
                'released_at' => $direction === 'outflow' ? now() : null,
                'notes' => $data['notes'] ?? null,
            ]);

            $sourceAccount = null;
            if (! empty($data['bank_account_id'])) {
                $sourceAccount = BankAccount::query()->whereKey($data['bank_account_id'])->lockForUpdate()->firstOrFail()->gl_account_id;
            } elseif (! empty($data['cash_account_id'])) {
                $sourceAccount = CashAccount::query()->whereKey($data['cash_account_id'])->lockForUpdate()->firstOrFail()->gl_account_id;
            }
            if (! $sourceAccount) {
                throw new LogicException('The selected bank or cash account has no GL mapping.');
            }

            $debitAccount = in_array($eventCode, ['customer_invoice_payment', 'unapplied_receipt'], true) ? $sourceAccount : $rule->debit_account_id;
            $creditAccount = in_array($eventCode, ['customer_invoice_payment', 'unapplied_receipt'], true) ? $rule->credit_account_id : $sourceAccount;
            $journal = $this->engine->createJournalEntry([
                'accounting_journal_id' => $rule->accounting_journal_id,
                'journal_type' => $eventCode === 'customer_invoice_payment' ? 'cash_receipts' : 'cash_disbursements',
                'entry_date' => $data['payment_date'],
                'reference_number' => $data['reference_no'] ?? $payment->payment_number,
                'source_module' => 'accounting',
                'source_type' => AccountingPayment::class,
                'source_id' => $payment->id,
                'description' => $rule->event_name.' — '.$payment->payment_number,
                'config_status' => $rule->config_status,
                'idempotency_key' => 'payment-je-'.$data['idempotency_key'],
            ], [
                ['chart_of_account_id' => $debitAccount, 'debit_amount' => $amount->toDecimal(), 'memo' => $payment->payment_number],
                ['chart_of_account_id' => $creditAccount, 'credit_amount' => $amount->toDecimal(), 'memo' => $payment->payment_number],
            ], $actor);
            $journal = $this->engine->postDirectly($journal, $actor, enforceMakerChecker: false);
            $payment->update(['journal_entry_id' => $journal->id]);

            if (! empty($data['bank_account_id'])) {
                $bank = BankAccount::query()->whereKey($data['bank_account_id'])->lockForUpdate()->firstOrFail();
                $cur = Money::fromDecimal((string) $bank->book_balance);
                $next = $direction === 'inflow' ? $cur->add($amount) : $cur->subtract($amount);
                $bank->update(['book_balance' => $next->toDecimal(), 'available_balance' => $next->toDecimal()]);

                BankTransaction::query()->create([
                    'bank_account_id' => $bank->id,
                    'transaction_date' => $data['payment_date'],
                    'transaction_type' => $direction === 'inflow' ? 'deposit' : 'withdrawal',
                    'amount' => $amount->toDecimal(),
                    'reference_no' => $data['reference_no'] ?? $payment->payment_number,
                    'description' => $data['notes'] ?? "Payment {$payment->payment_number}",
                    'accounting_payment_id' => $payment->id,
                ]);
            }

            if (! empty($data['cash_account_id'])) {
                $cash = CashAccount::query()->whereKey($data['cash_account_id'])->lockForUpdate()->firstOrFail();
                $cur = Money::fromDecimal((string) $cash->current_balance);
                $next = $direction === 'inflow' ? $cur->add($amount) : $cur->subtract($amount);
                $cash->update(['current_balance' => $next->toDecimal()]);
            }

            // Allocate to one or more CustomerInvoices or SupplierBills.
            $allocationRequests = $data['allocations'] ?? [];
            if ($allocationRequests === [] && ! empty($data['allocatable_type']) && ! empty($data['allocatable_id'])) {
                $allocationRequests = [[
                    'allocatable_type' => $data['allocatable_type'],
                    'allocatable_id' => $data['allocatable_id'],
                    'amount' => $amount->toDecimal(),
                ]];
            }
            if ($allocationRequests !== []) {
                $allocationTypes = array_values(array_unique(array_map(static fn (array $item): string => (string) ($item['allocatable_type'] ?? ''), $allocationRequests)));
                if (count($allocationTypes) !== 1 || ! in_array($allocationTypes[0], ['customer_invoice', 'supplier_bill'], true)) {
                    throw new InvalidArgumentException('Unsupported payment allocation target.');
                }
                if (($allocationTypes[0] === 'customer_invoice' && $direction !== 'inflow')
                    || ($allocationTypes[0] === 'supplier_bill' && $direction !== 'outflow')) {
                    throw new InvalidArgumentException('Payment direction does not match the allocation target.');
                }
                $allocatedTotal = Money::zero();
                foreach ($allocationRequests as $requestAllocation) {
                    $allocatedAmount = Money::fromDecimal((string) ($requestAllocation['amount'] ?? '0'));
                    if (! $allocatedAmount->isPositive()) {
                        throw new InvalidArgumentException('Each allocation amount must be positive.');
                    }
                    $allocatedTotal = $allocatedTotal->add($allocatedAmount);
                }
                if (! $allocatedTotal->equals($amount)) {
                    throw new InvalidArgumentException('Allocation amounts must equal the payment amount.');
                }
                foreach ($allocationRequests as $requestAllocation) {
                    $allocatedAmount = Money::fromDecimal((string) $requestAllocation['amount']);
                    $target = $allocationTypes[0] === 'customer_invoice'
                        ? CustomerInvoice::query()->whereKey($requestAllocation['allocatable_id'])->lockForUpdate()->firstOrFail()
                        : SupplierBill::query()->whereKey($requestAllocation['allocatable_id'])->lockForUpdate()->firstOrFail();
                    if (! in_array($target->status, ['approved', 'partially_paid', 'for_payment'], true)) {
                        throw new InvalidArgumentException('Only approved, outstanding invoices or bills can receive payments.');
                    }
                    $targetBalance = Money::fromDecimal((string) $target->balance_due);
                    if ($allocatedAmount->centavos() > $targetBalance->centavos()) {
                        throw new InvalidArgumentException('Payment allocation cannot exceed the target balance.');
                    }
                    PaymentAllocation::query()->create(['accounting_payment_id' => $payment->id, 'allocatable_type' => $allocationTypes[0], 'allocatable_id' => (int) $requestAllocation['allocatable_id'], 'allocated_amount' => $allocatedAmount->toDecimal()]);
                    $paid = Money::fromDecimal((string) $target->paid_amount)->add($allocatedAmount);
                    $balance = $targetBalance->subtract($allocatedAmount);
                    $target->update(['paid_amount' => $paid->toDecimal(), 'balance_due' => $balance->isZero() ? '0.00' : $balance->toDecimal(), 'status' => $balance->isZero() ? 'paid' : 'partially_paid']);
                }
            }

            $this->auditLogger->log('accounting.payment.recorded', AccountingPayment::class, $payment->id, null, [
                'payment_number' => $payment->payment_number,
                'direction' => $direction,
                'amount' => $amount->toDecimal(),
            ], $actor);

            return $payment;
        });
    }

    public function reversePayment(AccountingPayment $payment, string $reason, User $actor): AccountingPayment
    {
        if (trim($reason) === '') {
            throw new InvalidArgumentException('A reversal reason is required.');
        }

        return DB::transaction(function () use ($payment, $reason, $actor): AccountingPayment {
            $locked = AccountingPayment::query()->whereKey($payment->id)->lockForUpdate()->with('allocations')->firstOrFail();
            if ($locked->status !== 'posted' || ! $locked->journal_entry_id) {
                throw new LogicException('Only posted payments with a linked journal can be reversed.');
            }
            $journal = JournalEntry::query()->whereKey($locked->journal_entry_id)->firstOrFail();
            $this->engine->reverseJournalEntry($journal, $reason, $actor);
            $amount = Money::fromDecimal((string) $locked->amount);

            if ($locked->bank_account_id) {
                $bank = BankAccount::query()->whereKey($locked->bank_account_id)->lockForUpdate()->firstOrFail();
                $balance = Money::fromDecimal((string) $bank->book_balance);
                $next = $locked->direction === 'inflow' ? $balance->subtract($amount) : $balance->add($amount);
                $bank->update(['book_balance' => $next->toDecimal(), 'available_balance' => $next->toDecimal()]);
                BankTransaction::query()->create([
                    'bank_account_id' => $bank->id,
                    'transaction_date' => now('Asia/Manila')->toDateString(),
                    'transaction_type' => $locked->direction === 'inflow' ? 'withdrawal' : 'deposit',
                    'amount' => $amount->toDecimal(),
                    'reference_no' => 'REV-'.$locked->payment_number,
                    'description' => 'Reversal of '.$locked->payment_number,
                    'accounting_payment_id' => $locked->id,
                ]);
            }

            if ($locked->cash_account_id) {
                $cash = CashAccount::query()->whereKey($locked->cash_account_id)->lockForUpdate()->firstOrFail();
                $balance = Money::fromDecimal((string) $cash->current_balance);
                $next = $locked->direction === 'inflow' ? $balance->subtract($amount) : $balance->add($amount);
                $cash->update(['current_balance' => $next->toDecimal()]);
            }

            foreach ($locked->allocations as $allocation) {
                $target = $allocation->allocatable_type === 'customer_invoice'
                    ? CustomerInvoice::query()->whereKey($allocation->allocatable_id)->lockForUpdate()->first()
                    : SupplierBill::query()->whereKey($allocation->allocatable_id)->lockForUpdate()->first();
                if (! $target) {
                    throw new LogicException('The payment allocation target no longer exists; reversal requires review.');
                }
                $allocated = Money::fromDecimal((string) $allocation->allocated_amount);
                $paid = Money::fromDecimal((string) $target->paid_amount)->subtract($allocated);
                $balance = Money::fromDecimal((string) $target->balance_due)->add($allocated);
                $target->update([
                    'paid_amount' => max(0, $paid->centavos()) ? $paid->toDecimal() : '0.00',
                    'balance_due' => $balance->toDecimal(),
                    'status' => $allocation->allocatable_type === 'customer_invoice'
                        ? ($paid->isZero() ? 'approved' : 'partially_paid')
                        : ($paid->isZero() ? 'for_payment' : 'partially_paid'),
                ]);
            }

            $locked->update(['status' => 'reversed', 'notes' => trim(($locked->notes ? $locked->notes."\n" : '')."Reversed: {$reason}")]);
            $this->auditLogger->log('accounting.payment.reversed', AccountingPayment::class, $locked->id, ['status' => 'posted'], ['status' => 'reversed', 'reason' => $reason], $actor);

            return $locked->fresh('allocations');
        });
    }

    public function recordInternalTransfer(array $data, User $actor): InternalTransfer
    {
        $amount = Money::fromDecimal($data['amount']);
        if (! $amount->isPositive()) {
            throw new InvalidArgumentException('Internal transfer amount must be positive.');
        }

        return DB::transaction(function () use ($data, $amount, $actor): InternalTransfer {
            if (! empty($data['from_bank_account_id'])) {
                $from = BankAccount::query()->whereKey($data['from_bank_account_id'])->lockForUpdate()->firstOrFail();
                $next = Money::fromDecimal((string) $from->book_balance)->subtract($amount);
                $from->update(['book_balance' => $next->toDecimal(), 'available_balance' => $next->toDecimal()]);
            }
            if (! empty($data['to_bank_account_id'])) {
                $to = BankAccount::query()->whereKey($data['to_bank_account_id'])->lockForUpdate()->firstOrFail();
                $next = Money::fromDecimal((string) $to->book_balance)->add($amount);
                $to->update(['book_balance' => $next->toDecimal(), 'available_balance' => $next->toDecimal()]);
            }
            if (! empty($data['from_cash_account_id'])) {
                $fromC = CashAccount::query()->whereKey($data['from_cash_account_id'])->lockForUpdate()->firstOrFail();
                $fromC->update(['current_balance' => Money::fromDecimal((string) $fromC->current_balance)->subtract($amount)->toDecimal()]);
            }
            if (! empty($data['to_cash_account_id'])) {
                $toC = CashAccount::query()->whereKey($data['to_cash_account_id'])->lockForUpdate()->firstOrFail();
                $toC->update(['current_balance' => Money::fromDecimal((string) $toC->current_balance)->add($amount)->toDecimal()]);
            }

            $transfer = InternalTransfer::query()->create([
                'transfer_number' => 'TRF-'.now('Asia/Manila')->format('Ymd').'-'.strtoupper(Str::random(5)),
                'from_bank_account_id' => $data['from_bank_account_id'] ?? null,
                'to_bank_account_id' => $data['to_bank_account_id'] ?? null,
                'from_cash_account_id' => $data['from_cash_account_id'] ?? null,
                'to_cash_account_id' => $data['to_cash_account_id'] ?? null,
                'transfer_date' => $data['transfer_date'],
                'amount' => $amount->toDecimal(),
                'status' => 'posted',
                'memo' => $data['memo'] ?? null,
                'created_by' => $actor->id,
            ]);

            $this->auditLogger->log('accounting.internal_transfer.posted', InternalTransfer::class, $transfer->id, null, [
                'transfer_number' => $transfer->transfer_number,
                'amount' => $amount->toDecimal(),
            ], $actor);

            return $transfer;
        });
    }

    public function runDepreciationForPeriod(AccountingPeriod $period, User $actor): int
    {
        if (in_array($period->status, ['closed', 'locked'], true)) {
            throw new LogicException("Cannot run depreciation for {$period->status} period [{$period->code}].");
        }

        $assets = FixedAsset::query()->with('category')->where('status', 'active')->get();
        $count = 0;

        foreach ($assets as $asset) {
            if (DepreciationSchedule::query()->where('fixed_asset_id', $asset->id)->where('accounting_period_id', $period->id)->exists()) {
                continue; // Idempotent: prevent duplicate depreciation for same asset and period
            }

            $cost = Money::fromDecimal((string) $asset->acquisition_cost);
            $residual = Money::fromDecimal((string) $asset->residual_value);
            $accum = Money::fromDecimal((string) $asset->accumulated_depreciation);
            $depreciable = $cost->subtract($residual);
            $remaining = $depreciable->subtract($accum);

            if (! $remaining->isPositive() || $asset->useful_life_months <= 0) {
                continue;
            }

            $monthlyCentavos = intdiv($depreciable->centavos(), (int) $asset->useful_life_months);
            $depCentavos = min($monthlyCentavos, $remaining->centavos());
            if ($depCentavos <= 0) {
                continue;
            }

            $dep = Money::fromCentavos($depCentavos);
            $newAccum = $accum->add($dep);
            $newNbv = $cost->subtract($newAccum);

            DB::transaction(function () use ($asset, $period, $dep, $newAccum, $newNbv, $actor, &$count) {
                $cat = $asset->category;
                if (! $cat?->dep_expense_account_id || ! $cat?->accumulated_dep_account_id) {
                    throw new LogicException("Depreciation account mappings are required for asset {$asset->asset_code}.");
                }
                $jeId = null;
                if ($cat?->dep_expense_account_id && $cat?->accumulated_dep_account_id) {
                    $je = $this->engine->createJournalEntry([
                        'journal_type' => 'adjustment',
                        'accounting_period_id' => $period->id,
                        'entry_date' => $period->end_date->toDateString(),
                        'reference_number' => "{$asset->asset_code}-{$period->code}",
                        'source_module' => 'fixed_assets',
                        'source_type' => FixedAsset::class,
                        'source_id' => $asset->id,
                        'department_id' => $asset->department_id,
                        'description' => "Depreciation {$asset->asset_code} ({$period->code})",
                        'idempotency_key' => "dep-{$asset->id}-{$period->id}",
                    ], [
                        ['chart_of_account_id' => $cat->dep_expense_account_id, 'debit_amount' => $dep->toDecimal(), 'memo' => $asset->name],
                        ['chart_of_account_id' => $cat->accumulated_dep_account_id, 'credit_amount' => $dep->toDecimal(), 'memo' => $asset->name],
                    ], $actor);
                    $je = $this->engine->postDirectly($je, $actor, enforceMakerChecker: false);
                    $jeId = $je->id;
                }

                DepreciationSchedule::query()->create([
                    'fixed_asset_id' => $asset->id,
                    'accounting_period_id' => $period->id,
                    'depreciation_amount' => $dep->toDecimal(),
                    'accumulated_after' => $newAccum->toDecimal(),
                    'nbv_after' => $newNbv->toDecimal(),
                    'status' => 'posted',
                    'journal_entry_id' => $jeId,
                ]);

                $asset->update([
                    'accumulated_depreciation' => $newAccum->toDecimal(),
                    'net_book_value' => $newNbv->toDecimal(),
                ]);

                $count++;
            });
        }

        return $count;
    }

    public function closePeriod(AccountingPeriod $period, User $actor): AccountingPeriod
    {
        $unposted = JournalEntry::query()
            ->where('accounting_period_id', $period->id)
            ->whereIn('status', ['draft', 'for_review', 'approved'])
            ->count();

        if ($unposted > 0) {
            throw new LogicException("Cannot close period [{$period->code}]: {$unposted} unposted journal entries remain.");
        }

        $period->update([
            'status' => 'locked',
            'closed_by' => $actor->id,
            'closed_at' => now(),
        ]);

        $this->auditLogger->log('accounting.period.closed', AccountingPeriod::class, $period->id, null, ['status' => 'locked'], $actor);

        return $period->fresh();
    }

    public function reopenPeriod(AccountingPeriod $period, string $reason, User $actor): AccountingPeriod
    {
        if (trim($reason) === '') {
            throw new InvalidArgumentException('A documented reason is required to reopen a locked accounting period.');
        }

        $period->update([
            'status' => 'open',
            'reopened_by' => $actor->id,
            'reopened_at' => now(),
            'reopen_reason' => $reason,
        ]);

        $this->auditLogger->log('accounting.period.reopened', AccountingPeriod::class, $period->id, null, [
            'status' => 'open',
            'reason' => $reason,
        ], $actor);

        return $period->fresh();
    }
}
