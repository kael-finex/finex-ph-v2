<?php

namespace App\Domain\Accounting;

use App\Domain\Audit\AuditLogger;
use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class AccountingGovernanceService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function createAccount(array $data, User $actor): ChartOfAccount
    {
        return DB::transaction(function () use ($data, $actor) {
            $account = ChartOfAccount::query()->create([
                'account_code' => $data['account_code'],
                'account_name' => $data['account_name'],
                'account_type' => $data['account_type'],
                'parent_id' => $data['parent_id'] ?? null,
                'is_active' => $data['is_active'] ?? true,
                'config_status' => 'pending_accounting_policy',
            ]);

            $this->auditLogger->log('accounting.account.created', 'chart_of_account', $account->id, null, [
                'account_code' => $account->account_code,
                'account_type' => $account->account_type,
                'config_status' => $account->config_status,
            ], $actor);

            return $account;
        });
    }

    public function updateAccount(ChartOfAccount $account, array $data, User $actor): ChartOfAccount
    {
        return DB::transaction(function () use ($account, $data, $actor): ChartOfAccount {
            if ($account->lines()->exists() && isset($data['account_type']) && $data['account_type'] !== $account->account_type) {
                throw new InvalidArgumentException('An account referenced by journal lines cannot change classification type.');
            }

            $before = $account->only(['account_name', 'account_type', 'account_classification', 'parent_id', 'is_active']);
            $account->fill([
                'account_name' => $data['account_name'],
                'account_type' => $data['account_type'],
                'account_classification' => $data['account_classification'] ?? $account->account_classification,
                'parent_id' => $data['parent_id'] ?? null,
            ])->save();

            $this->auditLogger->log('accounting.account.updated', 'chart_of_account', $account->id, $before, $account->only(array_keys($before)), $actor);

            return $account->fresh();
        });
    }

    public function archiveAccount(ChartOfAccount $account, User $actor): ChartOfAccount
    {
        if ($account->lines()->exists()) {
            throw new InvalidArgumentException('An account referenced by financial transactions cannot be deleted; archive it only after an approved replacement mapping exists.');
        }

        return DB::transaction(function () use ($account, $actor): ChartOfAccount {
            $account->update(['is_active' => false, 'archived_at' => now()]);
            $this->auditLogger->log('accounting.account.archived', 'chart_of_account', $account->id, ['is_active' => true], ['is_active' => false], $actor);

            return $account->fresh();
        });
    }

    /**
     * Create a balanced double-entry journal entry in integer centavos.
     *
     * @param  array<int, array{chart_of_account_id:int, debit_amount:string|int|float, credit_amount:string|int|float, memo?:string|null}>  $lines
     */
    public function createJournalEntry(array $header, array $lines, User $actor): JournalEntry
    {
        if (count($lines) < 2) {
            throw new InvalidArgumentException('A double-entry journal requires at least two lines.');
        }

        if (! empty($header['idempotency_key'])) {
            $existing = JournalEntry::query()
                ->where('idempotency_key', $header['idempotency_key'])
                ->first();
            if ($existing) {
                return $existing;
            }
        }

        $totalDebitCentavos = 0;
        $totalCreditCentavos = 0;
        $normalizedLines = [];

        foreach ($lines as $line) {
            $debitCentavos = (int) round(((float) ($line['debit_amount'] ?? 0)) * 100);
            $creditCentavos = (int) round(((float) ($line['credit_amount'] ?? 0)) * 100);

            if ($debitCentavos < 0 || $creditCentavos < 0) {
                throw new InvalidArgumentException('Debit and credit amounts must be non-negative.');
            }
            if ($debitCentavos > 0 && $creditCentavos > 0) {
                throw new InvalidArgumentException('A single journal line cannot carry both debit and credit.');
            }
            if ($debitCentavos === 0 && $creditCentavos === 0) {
                throw new InvalidArgumentException('Each journal line must have a non-zero debit or credit.');
            }

            $totalDebitCentavos += $debitCentavos;
            $totalCreditCentavos += $creditCentavos;

            $normalizedLines[] = [
                'chart_of_account_id' => (int) $line['chart_of_account_id'],
                'debit_amount' => number_format($debitCentavos / 100, 2, '.', ''),
                'credit_amount' => number_format($creditCentavos / 100, 2, '.', ''),
                'memo' => $line['memo'] ?? null,
            ];
        }

        if ($totalDebitCentavos === 0 || $totalDebitCentavos !== $totalCreditCentavos) {
            throw new InvalidArgumentException('Journal entry is unbalanced: total debits must equal total credits.');
        }

        return DB::transaction(function () use ($header, $normalizedLines, $totalDebitCentavos, $totalCreditCentavos, $actor) {
            $entry = JournalEntry::query()->create([
                'entry_number' => $header['entry_number'] ?? ('JE-'.now()->format('Ymd').'-'.strtoupper(Str::random(6))),
                'loan_account_id' => $header['loan_account_id'] ?? null,
                'disbursement_request_id' => $header['disbursement_request_id'] ?? null,
                'payment_receipt_id' => $header['payment_receipt_id'] ?? null,
                'entry_date' => $header['entry_date'],
                'description' => $header['description'],
                'status' => 'draft',
                'config_status' => 'pending_accounting_policy',
                'total_debit' => number_format($totalDebitCentavos / 100, 2, '.', ''),
                'total_credit' => number_format($totalCreditCentavos / 100, 2, '.', ''),
                'created_by' => $actor->id,
                'idempotency_key' => $header['idempotency_key'] ?? null,
            ]);

            foreach ($normalizedLines as $line) {
                JournalEntryLine::query()->create([
                    'journal_entry_id' => $entry->id,
                    ...$line,
                ]);
            }

            $this->auditLogger->log('accounting.journal.created', 'journal_entry', $entry->id, null, [
                'entry_number' => $entry->entry_number,
                'total_debit' => $entry->total_debit,
                'total_credit' => $entry->total_credit,
            ], $actor);

            return $entry->load('lines.account');
        });
    }

    public function postJournalEntry(JournalEntry $entry, User $actor): JournalEntry
    {
        if ($entry->status !== 'draft') {
            throw new InvalidArgumentException('Only draft journal entries can be posted.');
        }

        return DB::transaction(function () use ($entry, $actor) {
            $locked = JournalEntry::query()->whereKey($entry->id)->lockForUpdate()->firstOrFail();

            $locked->update([
                'status' => 'posted',
                'posted_by' => $actor->id,
                'posted_at' => now(),
            ]);

            $this->auditLogger->log('accounting.journal.posted', 'journal_entry', $locked->id, ['status' => 'draft'], [
                'status' => 'posted',
                'posted_by' => $actor->id,
            ], $actor);

            return $locked->fresh(['lines.account']);
        });
    }

    public function updateDraftJournalEntry(JournalEntry $entry, array $header, array $lines, User $actor): JournalEntry
    {
        if ($entry->status !== 'draft') {
            throw new InvalidArgumentException('Only draft journal entries can be edited. Posted entries require an authorized reversal.');
        }

        $debit = 0;
        $credit = 0;
        $normalized = [];
        foreach ($lines as $line) {
            $dr = (int) round(((float) ($line['debit_amount'] ?? 0)) * 100);
            $cr = (int) round(((float) ($line['credit_amount'] ?? 0)) * 100);
            if (($dr > 0 && $cr > 0) || ($dr === 0 && $cr === 0) || $dr < 0 || $cr < 0) {
                throw new InvalidArgumentException('Each journal line must contain either a positive debit or a positive credit.');
            }
            $debit += $dr;
            $credit += $cr;
            $normalized[] = [
                'chart_of_account_id' => (int) $line['chart_of_account_id'],
                'debit_amount' => number_format($dr / 100, 2, '.', ''),
                'credit_amount' => number_format($cr / 100, 2, '.', ''),
                'memo' => $line['memo'] ?? null,
            ];
        }
        if (count($normalized) < 2 || $debit === 0 || $debit !== $credit) {
            throw new InvalidArgumentException('Journal entry is unbalanced: total debits must equal total credits.');
        }

        return DB::transaction(function () use ($entry, $header, $normalized, $debit, $actor): JournalEntry {
            $locked = JournalEntry::query()->whereKey($entry->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'draft') {
                throw new InvalidArgumentException('The journal changed state and is no longer editable.');
            }
            $before = $locked->only(['entry_date', 'description', 'total_debit', 'total_credit']);
            $locked->update([
                'entry_date' => $header['entry_date'],
                'description' => $header['description'],
                'total_debit' => number_format($debit / 100, 2, '.', ''),
                'total_credit' => number_format($debit / 100, 2, '.', ''),
            ]);
            $locked->lines()->delete();
            foreach ($normalized as $line) {
                $locked->lines()->create($line);
            }
            $this->auditLogger->log('accounting.journal.updated', 'journal_entry', $locked->id, $before, $locked->only(array_keys($before)), $actor);

            return $locked->fresh('lines.account');
        });
    }
}
