<?php

namespace App\Domain\Accounting;

use App\Models\Accounting\AccountingEventPosting;
use App\Models\Accounting\AccountingPostingRule;
use App\Models\Accounting\AccountingReconciliationException;
use App\Models\Accounting\LoanSubledgerEntry;
use App\Models\LoanAccount;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class LendingAccountingService
{
    public function __construct(
        private readonly AccountingEngineService $engine,
    ) {}

    /**
     * Idempotently record a lending subledger entry and balanced GL journal entry.
     *
     * @param array{principal?:string, interest?:string, fee?:string, penalty?:string} $split
     */
    public function recordLoanEvent(
        string $eventCode,
        LoanAccount $loanAccount,
        string $amountDecimal,
        string $idempotencyKey,
        User $actor,
        ?string $sourceType = null,
        ?int $sourceId = null,
        array $split = [],
    ): ?AccountingEventPosting {
        $existing = AccountingEventPosting::query()->where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return $existing;
        }

        $money = Money::fromDecimal($amountDecimal);
        if ($money->isZero() || $money->isNegative()) {
            return null;
        }

        return DB::transaction(function () use ($eventCode, $loanAccount, $money, $idempotencyKey, $actor, $sourceType, $sourceId, $split): AccountingEventPosting {
            $rule = AccountingPostingRule::query()
                ->where('event_code', $eventCode)
                ->where('is_active', true)
                ->first();

            if (! $rule || ! $rule->debit_account_id || ! $rule->credit_account_id) {
                AccountingReconciliationException::query()->create([
                    'exception_code' => 'EX-' . strtoupper(Str::random(8)),
                    'exception_type' => 'missing_account_ref',
                    'source_type' => $sourceType ?? LoanAccount::class,
                    'source_id' => $sourceId ?? $loanAccount->id,
                    'variance_amount' => $money->toDecimal(),
                    'description' => "Missing active posting rule or GL account mapping for lending event [{$eventCode}].",
                    'status' => 'open',
                ]);

                return AccountingEventPosting::query()->create([
                    'idempotency_key' => $idempotencyKey,
                    'event_code' => $eventCode,
                    'source_type' => $sourceType ?? LoanAccount::class,
                    'source_id' => $sourceId ?? $loanAccount->id,
                    'amount' => $money->toDecimal(),
                    'status' => 'exception',
                    'error_message' => "Missing posting rule [{$eventCode}].",
                ]);
            }

            $journalEntryId = null;
            try {
                $entry = $this->engine->createJournalEntry([
                    'accounting_journal_id' => $rule->accounting_journal_id,
                    'journal_type' => 'loan',
                    'loan_account_id' => $loanAccount->id,
                    'entry_date' => now('Asia/Manila')->toDateString(),
                    'reference_number' => $loanAccount->account_no,
                    'source_module' => 'lending',
                    'source_type' => $sourceType ?? LoanAccount::class,
                    'source_id' => $sourceId ?? $loanAccount->id,
                    'description' => "{$rule->event_name} — {$loanAccount->account_no}",
                    'config_status' => $rule->config_status,
                    'idempotency_key' => "je-{$idempotencyKey}",
                ], [
                    ['chart_of_account_id' => $rule->debit_account_id, 'debit_amount' => $money->toDecimal(), 'memo' => $loanAccount->account_no],
                    ['chart_of_account_id' => $rule->credit_account_id, 'credit_amount' => $money->toDecimal(), 'memo' => $loanAccount->account_no],
                ], $actor);

                if ($rule->auto_post && $rule->config_status === 'approved') {
                    $entry = $this->engine->postDirectly($entry, $actor, enforceMakerChecker: false);
                }
                $journalEntryId = $entry->id;
            } catch (Throwable $e) {
                AccountingReconciliationException::query()->create([
                    'exception_code' => 'EX-' . strtoupper(Str::random(8)),
                    'exception_type' => 'unposted_loan_tx',
                    'source_type' => $sourceType ?? LoanAccount::class,
                    'source_id' => $sourceId ?? $loanAccount->id,
                    'variance_amount' => $money->toDecimal(),
                    'description' => $e->getMessage(),
                    'status' => 'open',
                ]);
            }

            LoanSubledgerEntry::query()->firstOrCreate(
                ['idempotency_key' => "sub-{$idempotencyKey}"],
                [
                    'loan_account_id' => $loanAccount->id,
                    'event_type' => $eventCode,
                    'transaction_date' => now('Asia/Manila')->toDateString(),
                    'principal_delta' => $split['principal'] ?? '0.00',
                    'interest_delta' => $split['interest'] ?? '0.00',
                    'fee_delta' => $split['fee'] ?? '0.00',
                    'penalty_delta' => $split['penalty'] ?? '0.00',
                    'journal_entry_id' => $journalEntryId,
                ],
            );

            return AccountingEventPosting::query()->create([
                'idempotency_key' => $idempotencyKey,
                'event_code' => $eventCode,
                'source_type' => $sourceType ?? LoanAccount::class,
                'source_id' => $sourceId ?? $loanAccount->id,
                'journal_entry_id' => $journalEntryId,
                'amount' => $money->toDecimal(),
                'status' => $journalEntryId ? 'posted' : 'exception',
            ]);
        });
    }

    /**
     * Reconcile loan subledger principal outstanding vs posted GL Loan Principal Receivable (1110).
     *
     * @return array<string, mixed>
     */
    public function reconcileSubledgerVsGl(): array
    {
        $subledgerPrincipal = Money::fromDecimal((string) LoanAccount::query()->sum('principal_outstanding'));
        $glPrincipalCentavos = (int) round(((float) DB::table('journal_entry_lines as jel')
            ->join('journal_entries as je', 'je.id', '=', 'jel.journal_entry_id')
            ->join('chart_of_accounts as coa', 'coa.id', '=', 'jel.chart_of_account_id')
            ->where('je.status', 'posted')
            ->where('coa.account_code', '1110')
            ->selectRaw('COALESCE(SUM(jel.debit_amount - jel.credit_amount), 0) as net')
            ->value('net')) * 100);

        $glPrincipal = Money::fromCentavos($glPrincipalCentavos);
        $variance = $subledgerPrincipal->subtract($glPrincipal);

        return [
            'subledger_principal' => $subledgerPrincipal->toDecimal(),
            'gl_principal' => $glPrincipal->toDecimal(),
            'variance' => $variance->toDecimal(),
            'is_reconciled' => $variance->isZero(),
            'open_exceptions' => AccountingReconciliationException::query()->where('status', 'open')->latest()->limit(25)->get(),
        ];
    }
}
