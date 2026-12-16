<?php

namespace App\Domain\Lending;

use App\Models\CreditApprovalMemo;
use App\Models\CreditCommitteeReview;
use App\Models\Document;
use App\Models\LoanApplication;
use Illuminate\Support\Facades\Storage;

final class DisbursementReadiness
{
    public function assertReady(LoanApplication $locked): void
    {
        $hasApprovedDecision = CreditCommitteeReview::query()
            ->where('loan_application_id', $locked->id)
            ->whereIn('decision', ['approved', 'conditionally_approved'])
            ->exists()
            || CreditApprovalMemo::query()
                ->where('loan_application_id', $locked->id)
                ->where('status', 'approved')
                ->exists();

        if (! $hasApprovedDecision) {
            throw new \LogicException('Cannot move to Disbursement without an approved Credit Committee decision or Credit Approval Memo.');
        }

        $doc = $locked->documentation()->first();
        if (! $doc || $doc->client_approval_status !== 'client_approved' || $doc->signing_status !== 'signed') {
            throw new \LogicException('Cannot move to Disbursement until client confirmation and signed contract are recorded.');
        }

        $hasConfirmedInsurance = $locked->insuranceRecords()
            ->where('status', 'policy_confirmed')
            ->exists()
            || $locked->pioneerDeclarations()
                ->whereIn('status', ['confirmed', 'issued', 'approved'])
                ->exists();

        if (! $hasConfirmedInsurance) {
            throw new \LogicException('Cannot move to Disbursement until insurance is confirmed (policy_confirmed).');
        }

        $progress = app(DocumentProgressService::class)->summarizeOpportunity($locked);
        if ($progress['verified'] !== $progress['total']) {
            throw new \LogicException('Applicable mandatory evidence must be verified and clean before readiness.');
        }
        $signed = Document::query()->whereIn('subject_type', [LoanApplication::class, 'loan_application'])
            ->where('subject_id', $locked->id)->where('requirement_uuid', 'signed_contract')->latest('id')->limit(1)->get();
        $valid = $signed->contains(function ($document) {
            if ($document->status !== 'verified') {
                return false;
            }
            $version = $document->versions()->first();

            return $version && $version->version_no === $document->current_version_no && $version->scan_status === 'clean'
                && strlen((string) $version->sha256_hash) === 64 && $version->size_bytes > 0
                && Storage::disk($version->storage_disk)->exists($version->storage_path);
        });
        if (! $valid) {
            throw new \LogicException('A verified clean signed-contract attachment is required for readiness.');
        }
    }
}
