<?php

namespace App\Domain\Accounting;

use App\Domain\Audit\AuditLogger;
use App\Events\WorkflowSynchronized;
use App\Models\Accounting\AccountingJournal;
use App\Models\Accounting\AccountingPeriod;
use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;

class AccountingEngineService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Create a balanced double-entry journal entry in draft status using exact integer centavos.
     *
     * @param array<int, array{chart_of_account_id:int, debit_amount?:string|int|float, credit_amount?:string|int|float, memo?:string|null, department_id?:int|null, cost_center_id?:int|null}> $lines
     */
    public function createJournalEntry(array $header, array $lines, User $actor): JournalEntry
    {
        if (count($lines) < 2) {
            throw new InvalidArgumentException('A double-entry journal requires at least two lines.');
        }

        if (! empty($header['idempotency_key'])) {
            $existing = JournalEntry::query()->where('idempotency_key', $header['idempotency_key'])->first();
            if ($existing) {
                return $existing->load('lines');
            }
        }

        $entryDate = (string) $header['entry_date'];
        $period = $this->resolveOpenPeriod($entryDate, $header['accounting_period_id'] ?? null);

        $totalDebit = Money::zero();
        $totalCredit = Money::zero();
        $normalizedLines = [];

        $accountIds = array_unique(array_map(fn ($l) => (int) $l['chart_of_account_id'], $lines));
        $accounts = ChartOfAccount::query()->whereIn('id', $accountIds)->get()->keyBy('id');

        foreach ($lines as $line) {
            $accountId = (int) $line['chart_of_account_id'];
            $account = $accounts->get($accountId);
            if (! $account || ! $account->is_active || $account->archived_at !== null) {
                throw new InvalidArgumentException("Invalid or inactive Chart of Account ID [{$accountId}].");
            }

            $debit = Money::fromDecimal($line['debit_amount'] ?? 0);
            $credit = Money::fromDecimal($line['credit_amount'] ?? 0);

            if ($debit->isNegative() || $credit->isNegative()) {
                throw new InvalidArgumentException('Debit and credit amounts must be non-negative.');
            }
            if ($debit->isPositive() && $credit->isPositive()) {
                throw new InvalidArgumentException('A single journal line cannot carry both debit and credit.');
            }
            if ($debit->isZero() && $credit->isZero()) {
                throw new InvalidArgumentException('Each journal line must have a non-zero debit or credit.');
            }

            $totalDebit = $totalDebit->add($debit);
            $totalCredit = $totalCredit->add($credit);

            $normalizedLines[] = [
                'chart_of_account_id' => $accountId,
                'department_id' => $line['department_id'] ?? ($header['department_id'] ?? null),
                'cost_center_id' => $line['cost_center_id'] ?? ($header['cost_center_id'] ?? null),
                'debit_amount' => $debit->toDecimal(),
                'credit_amount' => $credit->toDecimal(),
                'memo' => $line['memo'] ?? null,
            ];
        }

        if ($totalDebit->isZero() || ! $totalDebit->equals($totalCredit)) {
            throw new InvalidArgumentException('Journal entry is unbalanced: total debits must equal total credits.');
        }

        $journal = ! empty($header['accounting_journal_id'])
            ? AccountingJournal::query()->find($header['accounting_journal_id'])
            : AccountingJournal::query()->where('journal_type', $header['journal_type'] ?? 'general')->first();

        return DB::transaction(function () use ($header, $normalizedLines, $totalDebit, $totalCredit, $period, $journal, $actor): JournalEntry {
            $entry = JournalEntry::query()->create([
                'entry_number' => $header['entry_number'] ?? ('JE-' . now('Asia/Manila')->format('Ymd') . '-' . strtoupper(Str::random(6))),
                'accounting_journal_id' => $journal?->id,
                'accounting_period_id' => $period?->id,
                'journal_type' => $header['journal_type'] ?? ($journal?->journal_type ?? 'general'),
                'loan_account_id' => $header['loan_account_id'] ?? null,
                'disbursement_request_id' => $header['disbursement_request_id'] ?? null,
                'payment_receipt_id' => $header['payment_receipt_id'] ?? null,
                'entry_date' => $header['entry_date'],
                'posting_date' => $header['posting_date'] ?? $header['entry_date'],
                'reference_number' => $header['reference_number'] ?? null,
                'source_module' => $header['source_module'] ?? 'accounting',
                'source_type' => $header['source_type'] ?? null,
                'source_id' => $header['source_id'] ?? null,
                'department_id' => $header['department_id'] ?? null,
                'cost_center_id' => $header['cost_center_id'] ?? null,
                'description' => $header['description'],
                'status' => 'draft',
                'config_status' => $header['config_status'] ?? 'pending_accounting_policy',
                'total_debit' => $totalDebit->toDecimal(),
                'total_credit' => $totalCredit->toDecimal(),
                'created_by' => $actor->id,
                'idempotency_key' => $header['idempotency_key'] ?? null,
            ]);

            foreach ($normalizedLines as $line) {
                JournalEntryLine::query()->create([
                    'journal_entry_id' => $entry->id,
                    ...$line,
                ]);
            }

            $this->auditLogger->log('accounting.journal.created', JournalEntry::class, $entry->id, null, [
                'entry_number' => $entry->entry_number,
                'total_debit' => $entry->total_debit,
                'total_credit' => $entry->total_credit,
            ], $actor);

            return $entry->fresh('lines.account');
        });
    }

    public function transitionJournalEntry(JournalEntry $entry, string $targetStatus, User $actor, bool $enforceMakerChecker = true): JournalEntry
    {
        $allowed = [
            'draft' => ['for_review', 'cancelled'],
            'for_review' => ['approved', 'returned', 'rejected'],
            'returned' => ['for_review', 'cancelled'],
            'approved' => ['posted', 'cancelled'],
        ];

        return DB::transaction(function () use ($entry, $targetStatus, $actor, $enforceMakerChecker, $allowed): JournalEntry {
            /** @var JournalEntry $locked */
            $locked = JournalEntry::query()->whereKey($entry->id)->lockForUpdate()->with('lines')->firstOrFail();

            if ($locked->status === 'posted' || $locked->status === 'reversed') {
                throw new LogicException("Posted or reversed journal entry [{$locked->entry_number}] is immutable.");
            }

            if (! in_array($targetStatus, $allowed[$locked->status] ?? [], true)) {
                throw new InvalidArgumentException("Cannot transition journal entry from [{$locked->status}] to [{$targetStatus}].");
            }

            if ($enforceMakerChecker && in_array($targetStatus, ['approved', 'posted'], true) && (int) $locked->created_by === (int) $actor->id) {
                throw new LogicException('Segregation of duties: journal preparer cannot approve or post their own journal entry.');
            }

            $updates = ['status' => $targetStatus];

            if ($targetStatus === 'for_review') {
                $updates['reviewed_by'] = null;
                $updates['reviewed_at'] = null;
            } elseif ($targetStatus === 'approved') {
                $updates['reviewed_by'] = $locked->reviewed_by ?? $actor->id;
                $updates['reviewed_at'] = $locked->reviewed_at ?? now();
                $updates['approved_by'] = $actor->id;
                $updates['approved_at'] = now();
            } elseif ($targetStatus === 'posted') {
                $this->assertEntryBalancedAndPeriodOpen($locked);
                $updates['posted_by'] = $actor->id;
                $updates['posted_at'] = now();
                $updates['posting_date'] = $locked->posting_date ?? $locked->entry_date;
            }

            $prevStatus = $locked->status;
            $locked->update($updates);

            $this->auditLogger->log("accounting.journal.{$targetStatus}", JournalEntry::class, $locked->id, ['status' => $prevStatus], ['status' => $targetStatus], $actor);

            if ($targetStatus === 'posted') {
                DB::afterCommit(function () use ($locked, $actor) {
                    event(new WorkflowSynchronized(
                        instanceUuid: (string) $locked->entry_number,
                        departmentId: $locked->department_id,
                        assignedUserId: $actor->id,
                        eventType: 'accounting.journal.posted',
                        stageCode: 'posted',
                        timestamp: now('Asia/Manila')->toIso8601String(),
                    ));
                });
            }

            return $locked->fresh('lines.account');
        });
    }

    public function postDirectly(JournalEntry $entry, User $actor, bool $enforceMakerChecker = true): JournalEntry
    {
        return DB::transaction(function () use ($entry, $actor, $enforceMakerChecker): JournalEntry {
            /** @var JournalEntry $locked */
            $locked = JournalEntry::query()->whereKey($entry->id)->lockForUpdate()->with('lines')->firstOrFail();

            if ($locked->status === 'posted') {
                return $locked;
            }
            if ($locked->status === 'reversed') {
                throw new LogicException("Reversed journal entry [{$locked->entry_number}] cannot be reposted.");
            }
            if ($enforceMakerChecker && (int) $locked->created_by === (int) $actor->id) {
                throw new LogicException('Segregation of duties: journal preparer cannot post their own journal entry.');
            }

            $this->assertEntryBalancedAndPeriodOpen($locked);

            $locked->update([
                'status' => 'posted',
                'approved_by' => $locked->approved_by ?? $actor->id,
                'approved_at' => $locked->approved_at ?? now(),
                'posted_by' => $actor->id,
                'posted_at' => now(),
                'posting_date' => $locked->posting_date ?? $locked->entry_date,
            ]);

            $this->auditLogger->log('accounting.journal.posted', JournalEntry::class, $locked->id, null, [
                'entry_number' => $locked->entry_number,
                'total_debit' => $locked->total_debit,
            ], $actor);

            return $locked->fresh('lines.account');
        });
    }

    public function reverseJournalEntry(JournalEntry $entry, string $reason, User $actor): JournalEntry
    {
        if (trim($reason) === '') {
            throw new InvalidArgumentException('A reversal reason is required.');
        }

        return DB::transaction(function () use ($entry, $reason, $actor): JournalEntry {
            /** @var JournalEntry $locked */
            $locked = JournalEntry::query()->whereKey($entry->id)->lockForUpdate()->with('lines')->firstOrFail();

            if ($locked->status !== 'posted') {
                throw new LogicException('Only posted journal entries can be reversed.');
            }

            $reversalLines = $locked->lines->map(fn (JournalEntryLine $line) => [
                'chart_of_account_id' => $line->chart_of_account_id,
                'department_id' => $line->department_id,
                'cost_center_id' => $line->cost_center_id,
                'debit_amount' => $line->credit_amount,
                'credit_amount' => $line->debit_amount,
                'memo' => 'Reversal: ' . ($line->memo ?? $locked->entry_number),
            ])->all();

            $reversal = $this->createJournalEntry([
                'accounting_journal_id' => $locked->accounting_journal_id,
                'journal_type' => $locked->journal_type,
                'entry_date' => now('Asia/Manila')->toDateString(),
                'reference_number' => 'REV-' . $locked->entry_number,
                'source_module' => $locked->source_module,
                'source_type' => JournalEntry::class,
                'source_id' => $locked->id,
                'department_id' => $locked->department_id,
                'description' => "Reversal of {$locked->entry_number}: {$reason}",
                'idempotency_key' => "rev-{$locked->id}",
            ], $reversalLines, $actor);

            $reversal = $this->postDirectly($reversal, $actor, enforceMakerChecker: false);

            $locked->update([
                'status' => 'reversed',
                'reversed_entry_id' => $reversal->id,
                'reversal_reason' => $reason,
            ]);

            $this->auditLogger->log('accounting.journal.reversed', JournalEntry::class, $locked->id, ['status' => 'posted'], [
                'status' => 'reversed',
                'reversal_entry_id' => $reversal->id,
                'reason' => $reason,
            ], $actor);

            return $reversal;
        });
    }

    private function resolveOpenPeriod(string $entryDate, ?int $periodId = null): ?AccountingPeriod
    {
        $period = $periodId
            ? AccountingPeriod::query()->find($periodId)
            : AccountingPeriod::query()
                ->whereDate('start_date', '<=', $entryDate)
                ->whereDate('end_date', '>=', $entryDate)
                ->first();

        if ($period && in_array($period->status, ['closed', 'locked'], true)) {
            throw new LogicException("Accounting period [{$period->code}] is {$period->status}; posting is prohibited.");
        }

        return $period;
    }

    private function assertEntryBalancedAndPeriodOpen(JournalEntry $entry): void
    {
        $this->resolveOpenPeriod((string) ($entry->posting_date?->toDateString() ?? $entry->entry_date?->toDateString()), $entry->accounting_period_id);

        $debit = Money::zero();
        $credit = Money::zero();
        foreach ($entry->lines as $line) {
            $debit = $debit->add(Money::fromDecimal($line->debit_amount));
            $credit = $credit->add(Money::fromDecimal($line->credit_amount));
        }

        if ($debit->isZero() || ! $debit->equals($credit)) {
            throw new LogicException("Journal entry [{$entry->entry_number}] is unbalanced and cannot be posted.");
        }
    }
}
