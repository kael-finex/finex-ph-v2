<?php

namespace Tests\Support;

use App\Domain\Documents\PrivateDocumentService;
use App\Models\CreditApprovalMemo;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\InsuranceRecord;
use App\Models\LeadChecklistItem;
use App\Models\LoanApplication;
use App\Models\LoanDocumentation;
use App\Models\User;
use Illuminate\Http\UploadedFile;

final class EvidenceFixtures
{
    /** Synthetic scanner verdict for isolated fixtures only; never an application bypass. */
    public static function document(string $subject, int $id, User $actor, string $key, bool $verified = true): Document
    {
        $type = DocumentType::query()->firstOrCreate(['code' => 'QA-SYNTHETIC'], [
            'name' => 'Synthetic evidence', 'category' => 'checklist', 'allowed_mimes' => 'text/plain', 'max_size_kb' => 1024, 'is_active' => true,
        ]);
        $doc = app(PrivateDocumentService::class)->upload(UploadedFile::fake()->createWithContent('synthetic.txt', 'Synthetic QA evidence only.'), $type, $subject, $id, null, 'Synthetic QA evidence', $actor, requirementUuid: $key);
        $doc->versions()->update(['scan_status' => 'clean']);
        if ($verified) {
            $doc->update(['status' => 'verified']);
        }

        return $doc->fresh();
    }

    public static function attach($item, User $actor): void
    {
        $lead = $item instanceof LeadChecklistItem;
        $doc = self::document($lead ? 'lead' : 'loan_application', $lead ? $item->lead_id : $item->loan_application_id,
            $actor, $item->item_code ?? $item->catalogItem?->item_code ?? 'fixture', $item->status === 'verified');
        $item->update(['document_id' => $doc->id]);
    }

    public static function readiness(LoanApplication $app, User $actor): void
    {
        CreditApprovalMemo::query()->firstOrCreate(['loan_application_id' => $app->id, 'status' => 'approved'], ['recommended_amount' => 1000, 'proposed_exposure' => 1000, 'prepared_by' => $actor->id]);
        LoanDocumentation::query()->updateOrCreate(['loan_application_id' => $app->id], ['client_approval_status' => 'client_approved', 'signing_status' => 'signed']);
        InsuranceRecord::query()->firstOrCreate(['loan_application_id' => $app->id, 'status' => 'policy_confirmed'], ['provider_or_broker' => 'Synthetic QA']);
        foreach ($app->checklistItems()->where('requirement_level', 'required')->where('status', '!=', 'not_applicable')->get() as $item) {
            $item->update(['status' => 'verified']);
            self::attach($item, $actor);
        }
        self::document('loan_application', $app->id, $actor, 'signed_contract');
    }
}
