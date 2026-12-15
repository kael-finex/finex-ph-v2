<?php

namespace App\Domain\Collections;

use App\Domain\Audit\AuditLogger;
use App\Models\ArProjection;
use App\Models\ArProjectionItem;
use App\Models\Cheque;
use App\Models\CollectionCase;
use App\Models\ExtensionRequest;
use App\Models\LoanAccount;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;

class CollectionService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function registerCheque(LoanAccount $account, array $data, User $actor): Cheque
    {
        return DB::transaction(function () use ($account, $data, $actor): Cheque {
            $cheque = Cheque::query()->create([
                'loan_account_id' => $account->id,
                'loan_installment_id' => $data['loan_installment_id'] ?? null,
                'cheque_number' => $data['cheque_number'],
                'bank_name' => $data['bank_name'],
                'account_number_masked' => $data['account_number_masked'] ?? null,
                'amount' => $data['amount'],
                'original_due_date' => $data['original_due_date'],
                'current_deposit_date' => $data['original_due_date'],
                'is_security_cheque' => (bool) ($data['is_security_cheque'] ?? false),
                'status' => 'in_custody',
                'physical_custody_holder_id' => $actor->id,
                'received_date' => now()->toDateString(),
            ]);

            $this->auditLogger->log('cheque.registered', Cheque::class, $cheque->id, null, ['cheque_number' => $cheque->cheque_number], $actor);

            return $cheque;
        });
    }

    public function createArProjection(int $cycleDay, string $cycleMonth, User $actor): ArProjection
    {
        if (! in_array($cycleDay, [2, 10, 17, 25], true)) {
            throw new InvalidArgumentException('Deposit cycle day must be 2, 10, 17, or 25.');
        }

        $depositDate = CarbonImmutable::parse("{$cycleMonth}-" . str_pad((string) $cycleDay, 2, '0', STR_PAD_LEFT));
        $projectionDate = match ($cycleDay) {
            2 => $depositDate->subMonthNoOverflow()->setDay(20),
            10 => $depositDate->subMonthNoOverflow()->setDay(28),
            17 => $depositDate->setDay(5),
            25 => $depositDate->setDay(12),
        };

        return DB::transaction(function () use ($cycleDay, $cycleMonth, $projectionDate, $depositDate, $actor): ArProjection {
            $projection = ArProjection::query()->create([
                'cycle_day' => $cycleDay,
                'cycle_month' => $cycleMonth,
                'projection_date' => $projectionDate->toDateString(),
                'deposit_date' => $depositDate->toDateString(),
                'status' => 'draft',
                'prepared_by' => $actor->id,
            ]);

            $cheques = Cheque::query()
                ->whereDate('current_deposit_date', $depositDate->toDateString())
                ->whereIn('status', ['in_custody', 'extended'])
                ->where('is_security_cheque', false)
                ->get();

            foreach ($cheques as $cheque) {
                ArProjectionItem::query()->create([
                    'ar_projection_id' => $projection->id,
                    'cheque_id' => $cheque->id,
                    'loan_account_id' => $cheque->loan_account_id,
                    'cheque_status_at_meeting' => $cheque->status === 'extended' ? 'approved_extension' : 'deposit',
                ]);
            }

            $this->auditLogger->log('ar_projection.created', ArProjection::class, $projection->id, null, ['cycle_day' => $cycleDay, 'deposit_date' => $depositDate->toDateString()], $actor);

            return $projection->fresh('items');
        });
    }

    public function countersignDepositRequest(ArProjection $projection, User $actor): ArProjection
    {
        if ($projection->prepared_by === $actor->id) {
            throw new LogicException('Two signatures required: the same user cannot both prepare and countersign the deposit request.');
        }

        return DB::transaction(function () use ($projection, $actor): ArProjection {
            /** @var ArProjection $locked */
            $locked = ArProjection::query()->whereKey($projection->id)->lockForUpdate()->firstOrFail();

            $locked->update([
                'status' => 'deposit_requested',
                'countersigned_by' => $actor->id,
                'countersigned_at' => now(),
            ]);

            $depositChequeIds = $locked->items()
                ->where('cheque_status_at_meeting', 'deposit')
                ->pluck('cheque_id');

            Cheque::query()
                ->whereIn('id', $depositChequeIds)
                ->where('status', 'in_custody')
                ->update(['status' => 'deposit_requested']);

            $this->auditLogger->log('ar_projection.countersigned', ArProjection::class, $locked->id, null, ['status' => 'deposit_requested'], $actor);

            return $locked->fresh('items');
        });
    }

    public function submitExtensionRequest(
        LoanAccount $account,
        Cheque $cheque,
        string $requestedNewDate,
        User $actor,
    ): ExtensionRequest {
        if ($cheque->loan_account_id !== $account->id) {
            throw new InvalidArgumentException('Cheque does not belong to the specified loan account.');
        }

        if (in_array($cheque->status, ['cleared', 'returned_to_borrower', 'on_hold'], true)) {
            throw new LogicException("Cheque in status [{$cheque->status}] cannot be extended.");
        }

        $now = CarbonImmutable::now();
        $dueDate = CarbonImmutable::parse($cheque->current_deposit_date);
        $daysBefore = $now->startOfDay()->diffInDays($dueDate->startOfDay(), false);

        $eligibility = 'eligible';
        if ($account->operational_status === 'restructured') {
            $eligibility = 'ineligible_restructured';
        } elseif ((float) $account->principal_amount > 5000000.00) {
            $eligibility = 'ineligible_over_5m';
        } elseif ($daysBefore < 7) {
            $eligibility = 'ineligible_late';
        }

        return DB::transaction(function () use ($account, $cheque, $requestedNewDate, $now, $eligibility, $actor): ExtensionRequest {
            $ext = ExtensionRequest::query()->create([
                'loan_account_id' => $account->id,
                'cheque_id' => $cheque->id,
                'written_request_received_at' => $now,
                'original_due_date' => $cheque->current_deposit_date,
                'requested_new_date' => $requestedNewDate,
                'principal_at_request' => $account->principal_amount,
                'eligibility_status' => $eligibility,
                'decision' => $eligibility === 'eligible' ? 'pending' : 'declined',
                'status' => $eligibility === 'eligible' ? 'logged' : 'declined',
                'fee_config_status' => 'pending_legal_approval',
            ]);

            $this->auditLogger->log('extension_request.logged', ExtensionRequest::class, $ext->id, null, ['eligibility' => $eligibility], $actor);

            return $ext;
        });
    }

    public function decideExtensionRequest(ExtensionRequest $ext, string $decision, ?string $feeAmount, User $actor): ExtensionRequest
    {
        if (! in_array($decision, ['approved', 'declined'], true)) {
            throw new InvalidArgumentException('Decision must be approved or declined.');
        }

        return DB::transaction(function () use ($ext, $decision, $feeAmount, $actor): ExtensionRequest {
            // A declined request is never billed
            $billedFee = $decision === 'approved' ? $feeAmount : null;

            $ext->update([
                'decision' => $decision,
                'decided_by' => $actor->id,
                'decided_at' => now(),
                'fee_amount' => $billedFee,
                'status' => $decision === 'approved' ? 'conditionally_approved' : 'declined',
            ]);

            $this->auditLogger->log("extension_request.{$decision}", ExtensionRequest::class, $ext->id, null, ['fee_amount' => $billedFee], $actor);

            return $ext->fresh();
        });
    }

    public function confirmExtensionFeeAndHold(ExtensionRequest $ext, User $actor): ExtensionRequest
    {
        if ($ext->decision !== 'approved') {
            throw new LogicException('Only approved extension requests can be confirmed.');
        }

        return DB::transaction(function () use ($ext, $actor): ExtensionRequest {
            $ext->update([
                'fee_settled_at' => now(),
                'hold_confirmed_by' => $actor->id,
                'hold_confirmed_at' => now(),
                'status' => 'completed',
            ]);

            $ext->cheque->update([
                'current_deposit_date' => $ext->requested_new_date,
                'status' => 'extended',
            ]);

            $this->auditLogger->log('extension_request.completed', ExtensionRequest::class, $ext->id, null, ['new_deposit_date' => $ext->requested_new_date->toDateString()], $actor);

            return $ext->fresh('cheque');
        });
    }

    public function recordBouncedCheque(Cheque $cheque, User $actor, ?string $notes = null): CollectionCase
    {
        return DB::transaction(function () use ($cheque, $actor, $notes): CollectionCase {
            $cheque->update(['status' => 'bounced']);

            $existing = CollectionCase::query()
                ->where('loan_account_id', $cheque->loan_account_id)
                ->whereNotIn('status', ['closed'])
                ->first();

            if ($existing) {
                $newBounceCount = $existing->bounce_count + 1;
                $existing->update([
                    'bounced_cheque_id' => $cheque->id,
                    'bounce_count' => $newBounceCount,
                    'notice_of_dishonor_sent_at' => now(),
                    'second_bounce_legal_notified_at' => $newBounceCount >= 2 ? ($existing->second_bounce_legal_notified_at ?? now()) : null,
                    'track' => 'track_b',
                ]);
                $case = $existing->fresh();
            } else {
                $now = CarbonImmutable::now();
                $case = CollectionCase::query()->create([
                    'loan_account_id' => $cheque->loan_account_id,
                    'bounced_cheque_id' => $cheque->id,
                    'track' => 'track_a',
                    'bounce_count' => 1,
                    'first_bounce_date' => $now->toDateString(),
                    'notice_of_dishonor_sent_at' => $now,
                    'field_visit_due_at' => $now->addHours(48),
                    'legal_endorsement_eligible_at' => $now->addDays(30),
                    'status' => 'open',
                    'assigned_officer_id' => $actor->id,
                    'notes' => $notes,
                ]);
            }

            $this->auditLogger->log('collection_case.bounced_cheque_recorded', CollectionCase::class, $case->id, null, [
                'bounce_count' => $case->bounce_count,
                'track' => $case->track,
            ], $actor);

            return $case;
        });
    }
}
