<?php

namespace App\Domain\Workflow;

use App\Domain\Audit\AuditLogger;
use App\Domain\Security\SegregationOfDutiesService;
use App\Models\RecordComment;
use App\Models\User;
use App\Models\WorkflowApprovalDecision;
use App\Models\WorkflowApprovalRequest;
use App\Models\WorkflowInstance;
use Illuminate\Support\Facades\DB;
use LogicException;

class ApprovalService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly SegregationOfDutiesService $sodService,
    ) {}

    public function requestApproval(WorkflowInstance $instance, array $data, User $requester): WorkflowApprovalRequest
    {
        return DB::transaction(function () use ($instance, $data, $requester): WorkflowApprovalRequest {
            $req = WorkflowApprovalRequest::query()->create([
                'workflow_instance_id' => $instance->id,
                'workflow_step_id' => $data['workflow_step_id'] ?? $instance->current_step_id,
                'approval_type' => $data['approval_type'] ?? 'workflow_gate',
                'mode' => $data['mode'] ?? 'sequential',
                'required_count' => max(1, (int) ($data['required_count'] ?? 1)),
                'status' => 'pending',
                'requested_by' => $requester->id,
                'department_id' => $instance->assigned_department_id,
                'expires_at' => $data['expires_at'] ?? null,
            ]);

            $this->auditLogger->log('approval.requested', WorkflowApprovalRequest::class, $req->id, null, ['type' => $req->approval_type], $requester);

            return $req;
        });
    }

    public function decide(WorkflowApprovalRequest $request, User $approver, string $decision, ?string $reason = null): WorkflowApprovalRequest
    {
        if (! $approver->can('approvals.decide')) {
            throw new LogicException('User is not authorized to make approval decisions.');
        }

        $requester = $request->requester;
        if (! $this->sodService->canApproveMakerChecker($requester, $approver)) {
            throw new LogicException('Self-approval is prohibited by Segregation of Duties.');
        }

        if ($request->expires_at && $request->expires_at->isPast()) {
            $request->forceFill(['status' => 'expired'])->save();
            throw new LogicException('Approval request has expired.');
        }

        if ($request->status !== 'pending') {
            throw new LogicException("Approval request is already [{$request->status}].");
        }

        if ($request->decisions()->where('approver_id', $approver->id)->exists()) {
            throw new LogicException('Duplicate approval by the same individual is prohibited.');
        }

        return DB::transaction(function () use ($request, $approver, $decision, $reason): WorkflowApprovalRequest {
            $seq = $request->decisions()->count() + 1;

            WorkflowApprovalDecision::query()->create([
                'approval_request_id' => $request->id,
                'approver_id' => $approver->id,
                'sequence_no' => $seq,
                'decision' => $decision,
                'reason' => $reason,
                'decided_at' => now(),
            ]);

            if (in_array($decision, ['rejected', 'returned'], true)) {
                $request->forceFill(['status' => $decision, 'decided_at' => now()])->save();
            } else {
                $approvedCount = $request->decisions()->where('decision', 'approved')->count();
                if ($approvedCount >= $request->required_count) {
                    $request->forceFill(['status' => 'approved', 'decided_at' => now()])->save();
                }
            }

            RecordComment::query()->create([
                'commentable_type' => WorkflowInstance::class,
                'commentable_id' => $request->workflow_instance_id,
                'author_id' => $approver->id,
                'body' => "Approval [{$request->reference_no}] decided: {$decision}".($reason ? " ({$reason})" : ''),
                'is_system_generated' => true,
            ]);

            $this->auditLogger->log(
                action: "approval.{$decision}",
                resourceType: WorkflowApprovalRequest::class,
                resourceId: $request->id,
                previousValues: ['status' => 'pending'],
                newValues: ['status' => $request->status, 'reason' => $reason],
                actor: $approver,
            );

            return $request->fresh('decisions');
        });
    }
}
