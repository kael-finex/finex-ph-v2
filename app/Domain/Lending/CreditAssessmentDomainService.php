<?php

namespace App\Domain\Lending;

use App\Domain\Audit\AuditLogger;
use App\Models\ComplianceScreening;
use App\Models\CreditCommitteeReview;
use App\Models\CreditInvestigation;
use App\Models\CreditVerification;
use App\Models\DepartmentHandoff;
use App\Models\FinancialAssessment;
use App\Models\InsuranceRecord;
use App\Models\LoanApplication;
use App\Models\LoanDocumentation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CreditAssessmentDomainService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function addVerification(LoanApplication $app, array $data, User $actor): CreditVerification
    {
        return DB::transaction(function () use ($app, $data, $actor): CreditVerification {
            $record = CreditVerification::query()->create([
                'loan_application_id' => $app->id,
                'subject_client_id' => $data['subject_client_id'] ?? $app->primary_client_id,
                'provider' => $data['provider'],
                'reference_no' => $data['reference_no'] ?? null,
                'requested_at' => $data['requested_at'] ?? now(),
                'completed_at' => ($data['status'] ?? 'pending') === 'completed' ? now() : null,
                'assigned_to' => $data['assigned_to'] ?? $actor->id,
                'status' => $data['status'] ?? 'pending',
                'findings' => $data['findings'] ?? null,
                'reviewer_comments' => $data['reviewer_comments'] ?? null,
            ]);

            $this->auditLogger->log('credit_verification.recorded', CreditVerification::class, $record->id, null, ['provider' => $record->provider, 'status' => $record->status], $actor);

            return $record;
        });
    }

    public function addInvestigation(LoanApplication $app, array $data, User $actor): CreditInvestigation
    {
        return DB::transaction(function () use ($app, $data, $actor): CreditInvestigation {
            $record = CreditInvestigation::query()->create([
                'loan_application_id' => $app->id,
                'investigation_type' => $data['investigation_type'],
                'subject_client_id' => $data['subject_client_id'] ?? $app->primary_client_id,
                'assigned_investigator_id' => $data['assigned_investigator_id'] ?? $actor->id,
                'visit_type' => $data['visit_type'] ?? 'desk',
                'location_summary' => $data['location_summary'] ?? null,
                'status' => $data['status'] ?? 'submitted',
                'findings' => $data['findings'] ?? null,
                'bplo_barangay_verified' => (bool) ($data['bplo_barangay_verified'] ?? false),
            ]);

            $this->auditLogger->log('credit_investigation.recorded', CreditInvestigation::class, $record->id, null, ['type' => $record->investigation_type, 'status' => $record->status], $actor);

            return $record;
        });
    }

    public function addFinancialAssessment(LoanApplication $app, array $data, User $actor): FinancialAssessment
    {
        return DB::transaction(function () use ($app, $data, $actor): FinancialAssessment {
            $nextVersion = ((int) FinancialAssessment::query()->where('loan_application_id', $app->id)->max('version_no')) + 1;

            $record = FinancialAssessment::query()->create([
                'loan_application_id' => $app->id,
                'version_no' => $nextVersion,
                'analyst_id' => $actor->id,
                'status' => $data['status'] ?? 'submitted',
                'currency' => 'PHP',
                'gross_income' => $data['gross_income'] ?? null,
                'operating_expenses' => $data['operating_expenses'] ?? null,
                'existing_debt_service' => $data['existing_debt_service'] ?? null,
                'net_cash_flow' => $data['net_cash_flow'] ?? null,
                // Keep calculation_config_status explicit; never invent unapproved formulas
                'calculation_config_status' => ! empty($data['calculation_formula_ref']) ? 'configured' : 'pending_configuration',
                'calculation_formula_ref' => $data['calculation_formula_ref'] ?? null,
                'bank_statement_summary' => $data['bank_statement_summary'] ?? null,
                'existing_borrowing_summary' => $data['existing_borrowing_summary'] ?? null,
                'analyst_findings' => $data['analyst_findings'] ?? null,
                'recommendation' => $data['recommendation'] ?? null,
            ]);

            $this->auditLogger->log('financial_assessment.created', FinancialAssessment::class, $record->id, null, ['version_no' => $nextVersion, 'config_status' => $record->calculation_config_status], $actor);

            return $record;
        });
    }

    public function addComplianceScreening(LoanApplication $app, array $data, User $actor): ComplianceScreening
    {
        return DB::transaction(function () use ($app, $data, $actor): ComplianceScreening {
            $status = $data['status'] ?? 'pending';
            $amlStatus = null;
            if (($data['screening_type'] ?? null) === 'aml') {
                $amlStatus = $data['aml_status'] ?? match ($status) {
                    'clear', 'certified' => 'cleared',
                    'potential_match', 'escalated' => 'on_hold',
                    default => 'pending',
                };
            }
            $record = ComplianceScreening::query()->create([
                'loan_application_id' => $app->id,
                'subject_client_id' => $data['subject_client_id'] ?? $app->primary_client_id,
                'screening_type' => $data['screening_type'],
                'status' => $status,
                'aml_status' => $amlStatus,
                'findings' => $data['findings'] ?? null,
                'escalation_notes' => $data['escalation_notes'] ?? null,
                'screened_by' => $actor->id,
                'screened_at' => now(),
                'certified_by' => $status === 'certified' ? $actor->id : null,
                'certified_at' => $status === 'certified' ? now() : null,
            ]);

            $this->auditLogger->log('compliance_screening.recorded', ComplianceScreening::class, $record->id, null, ['type' => $record->screening_type, 'status' => $record->status], $actor);

            return $record;
        });
    }

    public function recordCommitteeDecision(LoanApplication $app, array $data, User $actor): CreditCommitteeReview
    {
        if (! $actor->hasAnyRole(['Chief Executive Officer', 'Chief Operating Officer'])) {
            throw new InvalidArgumentException('Only the Chief Executive Officer or Chief Operating Officer may decide the lending approval gate.');
        }
        if ($app->assigned_cro_id === $actor->id || $app->created_by === $actor->id) {
            throw new InvalidArgumentException('Segregation of duties: application creator or assigned CRO cannot decide committee review.');
        }
        if ($data['decision'] === 'conditionally_approved' && trim((string) ($data['conditions'] ?? '')) === '') {
            throw new InvalidArgumentException('Conditional approval requires explicit conditions before it can be recorded.');
        }
        if ($data['decision'] === 'returned' && mb_strlen(trim((string) ($data['decision_notes'] ?? ''))) < 10) {
            throw new InvalidArgumentException('Returning an application requires actionable notes of at least 10 characters.');
        }

        return DB::transaction(function () use ($app, $data, $actor): CreditCommitteeReview {
            $lockedApp = LoanApplication::query()->whereKey($app->id)->lockForUpdate()->firstOrFail();
            if ($lockedApp->committeeReviews()->whereIn('decision', ['approved', 'conditionally_approved', 'returned', 'rejected'])->exists()) {
                throw new InvalidArgumentException('This application already has a final committee decision.');
            }

            $review = CreditCommitteeReview::query()->create([
                'loan_application_id' => $lockedApp->id,
                'meeting_date' => $data['meeting_date'] ?? now()->toDateString(),
                'cutoff_met' => (bool) ($data['cutoff_met'] ?? false),
                'readiness_status' => $data['readiness_status'] ?? 'ready',
                'decision' => $data['decision'],
                'conditions' => $data['conditions'] ?? null,
                'decision_notes' => $data['decision_notes'] ?? null,
                'decided_by' => $actor->id,
                'decided_at' => now(),
            ]);

            if (in_array($data['decision'], ['approved', 'conditionally_approved', 'deferred', 'rejected', 'returned'], true)) {
                $lockedApp->update([
                    'status' => $data['decision'],
                    'version_lock' => $lockedApp->version_lock + 1,
                ]);
            }

            $this->auditLogger->log('credit_committee.decided', CreditCommitteeReview::class, $review->id, null, ['decision' => $review->decision], $actor);

            return $review;
        });
    }

    public function addInsuranceRecord(LoanApplication $app, array $data, User $actor): InsuranceRecord
    {
        return DB::transaction(function () use ($app, $data, $actor): InsuranceRecord {
            $record = InsuranceRecord::query()->create([
                'loan_application_id' => $app->id,
                'provider_or_broker' => $data['provider_or_broker'],
                'application_reference' => $data['application_reference'] ?? null,
                'quotation_reference' => $data['quotation_reference'] ?? null,
                'quotation_amount' => $data['quotation_amount'] ?? null,
                'coverage_details' => $data['coverage_details'] ?? null,
                'status' => $data['status'] ?? 'pending_check',
                'policy_number' => $data['policy_number'] ?? null,
                'expiry_date' => $data['expiry_date'] ?? null,
                'assigned_to' => $actor->id,
            ]);

            $this->auditLogger->log('insurance_record.saved', InsuranceRecord::class, $record->id, null, ['status' => $record->status], $actor);

            return $record;
        });
    }

    public function updateDocumentation(LoanApplication $app, array $data, User $actor): LoanDocumentation
    {
        return DB::transaction(function () use ($app, $data, $actor): LoanDocumentation {
            $doc = LoanDocumentation::query()->firstOrCreate(['loan_application_id' => $app->id]);
            $doc->update([
                'lcps_reference' => $data['lcps_reference'] ?? $doc->lcps_reference,
                'tila_reference' => $data['tila_reference'] ?? $doc->tila_reference,
                'noa_reference' => $data['noa_reference'] ?? $doc->noa_reference,
                'client_approval_status' => $data['client_approval_status'] ?? $doc->client_approval_status ?? 'pending',
                'client_approved_at' => ($data['client_approval_status'] ?? null) === 'client_approved' && ! $doc->client_approved_at ? now() : $doc->client_approved_at,
                'signing_schedule_at' => $data['signing_schedule_at'] ?? $doc->signing_schedule_at,
                'signing_status' => $data['signing_status'] ?? $doc->signing_status ?? 'pending',
                'pdc_collection_status' => $data['pdc_collection_status'] ?? $doc->pdc_collection_status ?? 'pending',
                'notarization_status' => $data['notarization_status'] ?? $doc->notarization_status ?? 'pending',
                'physical_custody_location' => $data['physical_custody_location'] ?? $doc->physical_custody_location,
                'amla_cic_reported' => (bool) ($data['amla_cic_reported'] ?? $doc->amla_cic_reported),
                'dst_reported' => (bool) ($data['dst_reported'] ?? $doc->dst_reported),
                'phase6_handoff_ready' => (bool) ($data['phase6_handoff_ready'] ?? $doc->phase6_handoff_ready),
            ]);

            $this->auditLogger->log('loan_documentation.updated', LoanDocumentation::class, $doc->id, null, [
                'client_approval_status' => $doc->client_approval_status,
                'signing_status' => $doc->signing_status,
                'phase6_handoff_ready' => $doc->phase6_handoff_ready,
            ], $actor);

            return $doc->fresh();
        });
    }

    public function acknowledgeHandoff(DepartmentHandoff $handoff, User $actor): DepartmentHandoff
    {
        return DB::transaction(function () use ($handoff, $actor): DepartmentHandoff {
            $handoff->update([
                'status' => 'acknowledged',
                'acknowledged_by' => $actor->id,
                'acknowledged_at' => now(),
            ]);

            $this->auditLogger->log('department_handoff.acknowledged', DepartmentHandoff::class, $handoff->id, null, ['status' => 'acknowledged'], $actor);

            return $handoff->fresh();
        });
    }
}
