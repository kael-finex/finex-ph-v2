<?php

namespace App\Domain\Lending;

use App\Domain\Audit\AuditLogger;
use App\Domain\Documents\PrivateDocumentService;
use App\Domain\Pipeline\PipelineTransitionService;
use App\Enums\AccountStatus;
use App\Events\WorkflowSynchronized;
use App\Models\CreditInvestigation;
use App\Models\DocumentType;
use App\Models\LoanApplication;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use LogicException;

class InvestigationSchedulingService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly PipelineTransitionService $pipelineTransitionService,
        private readonly PrivateDocumentService $privateDocumentService,
    ) {}

    public function scheduleAppointment(LoanApplication $opportunity, array $data, User $actor): CreditInvestigation
    {
        $this->assertCanSchedule($actor);

        $investigatorId = (int) $data['assigned_investigator_id'];
        $date = (string) $data['scheduled_date'];
        $startTime = (string) $data['start_time'];
        $endTime = (string) $data['end_time'];

        $this->assertValidTimeWindow($date, $startTime, $endTime);
        $this->assertEligibleInvestigator($investigatorId);

        if ($this->isInvestigatorOnly($actor) && $investigatorId !== (int) $actor->id) {
            throw new LogicException('Credit Investigators may only schedule appointments assigned to themselves.');
        }

        return DB::transaction(function () use ($opportunity, $data, $actor, $investigatorId, $date, $startTime, $endTime): CreditInvestigation {
            // Serialize concurrent bookings for the same investigator on MariaDB/InnoDB.
            User::query()->whereKey($investigatorId)->lockForUpdate()->firstOrFail();

            $this->assertNoScheduleOverlap($investigatorId, $date, $startTime, $endTime);

            $duplicate = CreditInvestigation::query()
                ->where('loan_application_id', $opportunity->id)
                ->where('scheduled_date', $date)
                ->where('start_time', $startTime)
                ->where('appointment_status', 'scheduled')
                ->exists();

            if ($duplicate) {
                throw new LogicException('An identical investigation appointment is already scheduled for this Opportunity.');
            }

            $inv = CreditInvestigation::query()->create([
                'loan_application_id' => $opportunity->id,
                'investigation_type' => $data['investigation_type'] ?? 'external',
                'visit_type' => $data['visit_type'] ?? 'business',
                'subject_client_id' => $opportunity->primary_client_id,
                'assigned_investigator_id' => $investigatorId,
                'location_summary' => $data['location'],
                'location' => $data['location'],
                'scheduled_date' => $date,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'appointment_status' => 'scheduled',
                'notes' => $data['notes'] ?? null,
                'status' => 'scheduled',
            ]);

            if ($opportunity->opportunity_stage === 'new') {
                $this->pipelineTransitionService->transitionOpportunity(
                    $opportunity,
                    'scheduled',
                    $actor,
                    $opportunity->version_lock,
                );
            }

            $this->auditLogger->log(
                'investigation.scheduled',
                CreditInvestigation::class,
                $inv->id,
                null,
                [
                    'loan_application_id' => $opportunity->id,
                    'assigned_investigator_id' => $investigatorId,
                    'scheduled_date' => $date,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                ],
                $actor,
            );

            DB::afterCommit(function () use ($opportunity, $investigatorId) {
                event(new WorkflowSynchronized(
                    instanceUuid: (string) $opportunity->uuid,
                    departmentId: $opportunity->assigned_department_id,
                    assignedUserId: $investigatorId,
                    eventType: 'investigation.scheduled',
                    stageCode: 'scheduled',
                    timestamp: now('Asia/Manila')->toIso8601String(),
                ));
            });

            return $inv->fresh(['investigator', 'loanApplication']);
        });
    }

    public function rescheduleAppointment(CreditInvestigation $appointment, array $data, User $actor): CreditInvestigation
    {
        $this->assertCanMutateAppointment($appointment, $actor);

        $investigatorId = (int) ($data['assigned_investigator_id'] ?? $appointment->assigned_investigator_id);
        $date = (string) $data['scheduled_date'];
        $startTime = (string) $data['start_time'];
        $endTime = (string) $data['end_time'];

        $this->assertValidTimeWindow($date, $startTime, $endTime);
        $this->assertEligibleInvestigator($investigatorId);

        if ($this->isInvestigatorOnly($actor) && $investigatorId !== (int) $actor->id) {
            throw new LogicException('Credit Investigators may not reassign appointments to another investigator.');
        }

        return DB::transaction(function () use ($appointment, $data, $actor, $investigatorId, $date, $startTime, $endTime): CreditInvestigation {
            $lockedAppt = CreditInvestigation::query()->whereKey($appointment->id)->lockForUpdate()->firstOrFail();
            if ($lockedAppt->appointment_status !== 'scheduled') {
                throw new LogicException('Only active scheduled appointments can be rescheduled.');
            }

            User::query()->whereKey($investigatorId)->lockForUpdate()->firstOrFail();
            $this->assertNoScheduleOverlap($investigatorId, $date, $startTime, $endTime, $lockedAppt->id);

            $lockedAppt->update([
                'appointment_status' => 'rescheduled',
                'status' => 'rescheduled',
            ]);

            $replacement = CreditInvestigation::query()->create([
                'loan_application_id' => $appointment->loan_application_id,
                'investigation_type' => $appointment->investigation_type,
                'visit_type' => $data['visit_type'] ?? $appointment->visit_type,
                'subject_client_id' => $appointment->subject_client_id,
                'assigned_investigator_id' => $investigatorId,
                'location_summary' => $data['location'] ?? $appointment->location,
                'location' => $data['location'] ?? $appointment->location,
                'scheduled_date' => $date,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'appointment_status' => 'scheduled',
                'rescheduled_from_id' => $appointment->id,
                'notes' => $data['notes'] ?? $appointment->notes,
                'status' => 'scheduled',
            ]);

            $this->auditLogger->log(
                'investigation.rescheduled',
                CreditInvestigation::class,
                $replacement->id,
                ['rescheduled_from_id' => $appointment->id, 'old_date' => (string) $appointment->scheduled_date],
                ['scheduled_date' => $date, 'start_time' => $startTime, 'end_time' => $endTime],
                $actor,
            );

            return $replacement->fresh(['investigator', 'loanApplication']);
        });
    }

    public function cancelAppointment(CreditInvestigation $appointment, string $reason, User $actor): CreditInvestigation
    {
        $this->assertCanMutateAppointment($appointment, $actor);

        if (trim($reason) === '') {
            throw new LogicException('A cancellation reason is required.');
        }

        return DB::transaction(function () use ($appointment, $reason, $actor): CreditInvestigation {
            $lockedAppt = CreditInvestigation::query()->whereKey($appointment->id)->lockForUpdate()->firstOrFail();
            if ($lockedAppt->appointment_status !== 'scheduled') {
                throw new LogicException('Only active scheduled appointments can be cancelled.');
            }

            $lockedAppt->update([
                'appointment_status' => 'cancelled',
                'status' => 'cancelled',
                'cancellation_reason' => trim($reason),
            ]);

            $this->auditLogger->log(
                'investigation.cancelled',
                CreditInvestigation::class,
                $lockedAppt->id,
                null,
                ['reason' => trim($reason)],
                $actor,
            );

            return $lockedAppt->fresh();
        });
    }

    public function completeInvestigation(
        CreditInvestigation $appointment,
        array $data,
        ?UploadedFile $file,
        User $actor,
    ): CreditInvestigation {
        $this->assertCanMutateAppointment($appointment, $actor);

        return DB::transaction(function () use ($appointment, $data, $file, $actor): CreditInvestigation {
            $lockedAppt = CreditInvestigation::query()->whereKey($appointment->id)->lockForUpdate()->firstOrFail();
            if ($lockedAppt->appointment_status !== 'scheduled') {
                throw new LogicException('Only active scheduled appointments can be marked completed.');
            }

            $reportFile = $data['report_file'] ?? $file;
            $photosFile = $data['photos'] ?? null;
            $barangayFile = $data['barangay_verification'] ?? null;
            $permitFile = $data['business_permit_office_verification'] ?? null;
            if (! $reportFile || ! $photosFile || ! $barangayFile || ! $permitFile || trim((string) ($data['findings'] ?? '')) === '') {
                throw new LogicException('A business/home visit requires findings, report, photographs, barangay verification and Business Permit Office verification evidence.');
            }

            $opportunity = $appointment->loanApplication;
            $docType = DocumentType::query()->where('code', 'DOC-0006')->first()
                ?? DocumentType::query()->firstOrCreate(
                    ['code' => 'DOC-0006'],
                    [
                        'name' => 'File Checklist',
                        'category' => 'checklist',
                        'allowed_mimes' => 'application/pdf,image/jpeg,image/png,text/plain',
                        'max_size_kb' => 10240,
                        'is_active' => true,
                    ],
                );

            $uploadEvidence = function (UploadedFile $evidence, string $label) use ($docType, $opportunity, $appointment, $actor) {
                return $this->privateDocumentService->upload(
                    file: $evidence,
                    docType: $docType,
                    subjectType: 'loan_application',
                    subjectId: $opportunity->id,
                    instance: null,
                    title: "CI {$label} ({$appointment->visit_type}) - {$opportunity->application_no}",
                    actor: $actor,
                    recordUuid: $opportunity->uuid,
                    requirementUuid: 'ci-'.$label.'-'.$appointment->id,
                );
            };

            $reportDocument = $uploadEvidence($reportFile, 'Report');
            $photosDocument = $uploadEvidence($photosFile, 'Photographs');
            $barangayDocument = $uploadEvidence($barangayFile, 'Barangay Verification');
            $permitDocument = $uploadEvidence($permitFile, 'BPLO Verification');

            $appointment->update([
                'appointment_status' => 'completed',
                'status' => 'completed',
                'findings' => $data['findings'] ?? $appointment->findings,
                'bplo_barangay_verified' => (bool) ($data['bplo_barangay_verified'] ?? $appointment->bplo_barangay_verified),
                'document_id' => $reportDocument->id,
                'photos_document_id' => $photosDocument->id,
                'barangay_verification_document_id' => $barangayDocument->id,
                'business_permit_office_verification_document_id' => $permitDocument->id,
                'submitted_by' => $actor->id,
                'submitted_at' => now(),
                'verification_status' => 'pending',
                'verification_notes' => $data['verification_notes'] ?? null,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
            ]);

            $this->auditLogger->log(
                'investigation.completed',
                CreditInvestigation::class,
                $appointment->id,
                null,
                ['document_id' => $reportDocument->id, 'photos_document_id' => $photosDocument->id, 'verification_status' => 'pending'],
                $actor,
            );

            return $appointment->fresh(['investigator', 'loanApplication']);
        });
    }

    public function verifyInvestigation(CreditInvestigation $appointment, string $status, ?string $notes, User $actor): CreditInvestigation
    {
        $this->assertCanSchedule($actor);
        if (! $actor->hasRole('Credit Assessment Department')) {
            throw new LogicException('Only the Credit Assessment Department may verify a site visit report.');
        }
        if ($actor->hasRole('Credit Investigator') && (int) $appointment->assigned_investigator_id === (int) $actor->id) {
            throw new LogicException('The assigned investigator cannot verify their own site visit report.');
        }
        if (! in_array($status, ['verified', 'rejected'], true)) {
            throw new LogicException('Site visit verification status is invalid.');
        }
        if ($status === 'rejected' && mb_strlen(trim((string) $notes)) < 10) {
            throw new LogicException('A rejection reason of at least 10 characters is required.');
        }

        return DB::transaction(function () use ($appointment, $status, $notes, $actor): CreditInvestigation {
            $locked = CreditInvestigation::query()->whereKey($appointment->id)->lockForUpdate()->firstOrFail();
            if ($locked->appointment_status !== 'completed' || ! $locked->document_id || ! $locked->photos_document_id || ! $locked->barangay_verification_document_id || ! $locked->business_permit_office_verification_document_id) {
                throw new LogicException('All site visit evidence must be submitted before verification.');
            }
            $locked->update([
                'verification_status' => $status,
                'verification_notes' => $notes ? trim($notes) : null,
                'verified_by' => $actor->id,
                'verified_at' => now(),
            ]);
            $this->auditLogger->log(
                'investigation.verified',
                CreditInvestigation::class,
                $locked->id,
                ['verification_status' => $locked->getOriginal('verification_status')],
                ['verification_status' => $status, 'notes' => $notes],
                $actor,
            );

            return $locked->fresh(['investigator', 'submitter', 'verifier']);
        });
    }

    private function assertCanSchedule(User $actor): void
    {
        if (
            ! $actor->can('credit-investigations.manage')
            && ! $actor->hasAnyRole(['Credit Assessment Department', 'Credit Investigator', 'Developer'])
        ) {
            throw new LogicException('Only CAD or Credit Investigator may manage investigation appointments.');
        }
    }

    private function isInvestigatorOnly(User $actor): bool
    {
        return $actor->hasRole('Credit Investigator')
            && ! $actor->hasAnyRole(['Credit Assessment Department', 'Chief Executive Officer', 'Chief Operating Officer', 'Developer']);
    }

    private function assertCanMutateAppointment(CreditInvestigation $appointment, User $actor): void
    {
        $this->assertCanSchedule($actor);

        if ($this->isInvestigatorOnly($actor) && (int) $appointment->assigned_investigator_id !== (int) $actor->id) {
            throw new LogicException('You may only modify investigation appointments assigned to you.');
        }
    }

    private function assertEligibleInvestigator(int $investigatorId): void
    {
        $investigator = User::query()->find($investigatorId);
        if (! $investigator || $investigator->account_status !== AccountStatus::Active) {
            throw new LogicException('Assigned investigator must be an active user account.');
        }

        if (! $investigator->hasAnyRole(['Credit Investigator', 'Credit Assessment Department'])) {
            throw new LogicException('Assigned user must hold an active Credit Investigator or CAD role.');
        }
    }

    private function assertValidTimeWindow(string $date, string $startTime, string $endTime): void
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            throw new LogicException('Scheduled date must use YYYY-MM-DD format.');
        }
        if (CarbonImmutable::createFromFormat('Y-m-d', $date, 'Asia/Manila')->isBefore(CarbonImmutable::today('Asia/Manila'))) {
            throw new LogicException('Investigation date cannot be in the past.');
        }
        $hhmm = '/^([01]\d|2[0-3]):[0-5]\d$/';
        if (! preg_match($hhmm, $startTime) || ! preg_match($hhmm, $endTime)) {
            throw new LogicException('Start and end times must use 24-hour HH:mm format.');
        }
        if ($endTime <= $startTime) {
            throw new LogicException('End time must be after start time.');
        }
    }

    private function assertNoScheduleOverlap(
        int $investigatorId,
        string $date,
        string $startTime,
        string $endTime,
        ?int $ignoreId = null,
    ): void {
        $overlap = CreditInvestigation::query()
            ->where('assigned_investigator_id', $investigatorId)
            ->whereDate('scheduled_date', $date)
            ->where('appointment_status', 'scheduled')
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->exists();

        if ($overlap) {
            throw new LogicException('Investigator already has an overlapping scheduled appointment during this time window.');
        }
    }
}
