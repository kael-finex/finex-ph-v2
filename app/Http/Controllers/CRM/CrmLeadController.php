<?php

namespace App\Http\Controllers\CRM;

use App\Domain\Audit\AuditLogger;
use App\Domain\Clients\ClientService;
use App\Domain\Documents\PrivateDocumentService;
use App\Domain\Lending\DocumentProgressService;
use App\Domain\Lending\IndustryChecklistService;
use App\Domain\Pipeline\PipelineTransitionService;
use App\Http\Controllers\Controller;
use App\Models\ApplicationChecklistItem;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Department;
use App\Models\Document;
use App\Models\Industry;
use App\Models\Lead;
use App\Models\LeadChecklistItem;
use App\Models\PipelineStage;
use App\Models\RecordComment;
use App\Models\User;
use App\Models\UserViewPreference;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CrmLeadController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('crm.view'), 403);

        $search = trim((string) $request->query('search', ''));
        $stageFilter = trim((string) $request->query('stage', ''));

        $outcomeFilter = trim((string) $request->string('outcome', 'active'));
        $leads = Lead::query()
            ->with([
                'assignedCro:id,name',
                'assignedCro.roles:id,name,is_active,archived_at',
                'assignedCro.employeeProfile:id,user_id,avatar_path,display_title',
                'assignedCro.primaryDepartmentMembership.department:id,name',
                'assignedDepartment:id,code,name',
                'industry:id,code,name',
                'convertedClient:id,client_code,display_name',
                'convertedOpportunity:id,application_no,opportunity_stage,status',
                'convertedByUser:id,name',
            ])
            ->when($outcomeFilter === 'active', fn ($q) => $q->where('stage', '!=', 'converted'))
            ->when($outcomeFilter === 'returned', fn ($q) => $q
                ->where('stage', '!=', 'converted')
                ->whereHas('convertedOpportunity', fn ($opportunity) => $opportunity->where('status', 'returned_to_cro')))
            ->when($outcomeFilter === 'converted', fn ($q) => $q->where('stage', 'converted'))
            ->when($outcomeFilter === 'lost', fn ($q) => $q->where('stage', 'lost'))
            ->when($request->filled('industry_id'), fn ($q) => $q->where('industry_id', (int) $request->integer('industry_id')))
            ->when($request->filled('assigned_cro_id'), fn ($q) => $q->where('assigned_cro_id', (int) $request->integer('assigned_cro_id')))
            ->when($search !== '', fn ($q) => $q->where(fn ($s) => $s
                ->where('lead_code', 'like', "%{$search}%")
                ->orWhere('company_or_name', 'like', "%{$search}%")
                ->orWhere('contact_person', 'like', "%{$search}%")))
            ->when($stageFilter !== '', fn ($q) => $q->where('stage', $stageFilter))
            ->latest('id')
            ->paginate(100)
            ->withQueryString();

        $progressMap = app(DocumentProgressService::class)->summarizeLeadsBatch($leads->getCollection());
        $leadIds = $leads->getCollection()->pluck('id');
        $commentCounts = RecordComment::query()
            ->where('commentable_type', Lead::class)
            ->whereIn('commentable_id', $leadIds)
            ->selectRaw('commentable_id, count(*) as aggregate')
            ->groupBy('commentable_id')
            ->pluck('aggregate', 'commentable_id');
        $attachmentCounts = Document::query()
            ->where('subject_type', Lead::class)
            ->whereIn('subject_id', $leadIds)
            ->selectRaw('subject_id, count(*) as aggregate')
            ->groupBy('subject_id')
            ->pluck('aggregate', 'subject_id');
        $leads->getCollection()->transform(function (Lead $lead) use ($progressMap): Lead {
            $summary = $progressMap[$lead->id] ?? null;
            $overall = $summary['overall'] ?? ['total' => 0, 'collected' => 0, 'verified' => 0, 'missing' => 0, 'percent' => 0, 'verified_percent' => 0];
            $lead->setAttribute('progress', $overall);
            $lead->setAttribute('checklist_total_count', $overall['total']);
            $lead->setAttribute('checklist_collected_count', $overall['collected']);
            $lead->setAttribute('checklist_verified_count', $overall['verified']);
            $lead->setAttribute('checklist_pending_count', $overall['missing']);
            $employee = $lead->assignedCro;
            $lead->setAttribute('assigned_employee', $employee ? [
                'id' => $employee->id,
                'name' => $employee->name,
                'avatar' => $employee->employeeProfile?->avatar_path ? route('directory.employees.avatar', $employee) : null,
                'role' => $employee->activeRoles()->pluck('name')->first(),
                'department' => $employee->primaryDepartmentMembership?->department?->name,
                'position' => $employee->employeeProfile?->display_title,
            ] : null);

            return $lead;
        });
        $leads->getCollection()->each(function (Lead $lead) use ($commentCounts, $attachmentCounts): void {
            $lead->setAttribute('comments_count', (int) ($commentCounts[$lead->id] ?? 0));
            $lead->setAttribute('attachments_count', (int) ($attachmentCounts[$lead->id] ?? 0));
        });

        $stages = PipelineStage::query()
            ->where('pipeline_key', 'leads_provisional')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $pref = UserViewPreference::query()
            ->where('user_id', $request->user()->id)
            ->where('module_key', 'crm_leads')
            ->first();

        return Inertia::render('crm/leads/index', [
            'leads' => $leads,
            'stages' => $stages,
            'industries' => Industry::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']),
            'users' => User::query()->where('account_status', 'active')->orderBy('name')->get(['id', 'name']),
            'filters' => [
                'search' => $search,
                'stage' => $stageFilter,
                'outcome' => $outcomeFilter,
                'industry_id' => $request->filled('industry_id') ? (string) $request->integer('industry_id') : '',
                'assigned_cro_id' => $request->filled('assigned_cro_id') ? (string) $request->integer('assigned_cro_id') : '',
            ],
            'preferredView' => $pref?->default_view ?? 'kanban',
            'canConfigureStages' => $request->user()?->can('workflows.update') || $request->user()?->can('settings.manage'),
            'canOverrideIncompleteConversion' => $this->canOverrideIncompleteConversion($request->user()),
        ]);
    }

    public function show(Request $request, Lead $lead, IndustryChecklistService $checklistService): Response
    {
        abort_unless($request->user()?->can('crm.view'), 403);

        $lead->load([
            'assignedCro:id,name',
            'assignedDepartment:id,code,name',
            'industry:id,code,name',
            'convertedClient:id,client_code,display_name',
            'convertedOpportunity:id,application_no,opportunity_stage,status',
            'convertedByUser:id,name',
        ]);

        $potentialDuplicates = Lead::query()
            ->where('id', '!=', $lead->id)
            ->where(function ($q) use ($lead) {
                $q->where('company_or_name', $lead->company_or_name);
                if ($lead->email) {
                    $q->orWhere('email', $lead->email);
                }
                if ($lead->phone) {
                    $q->orWhere('phone', $lead->phone);
                }
            })
            ->limit(5)
            ->get(['id', 'lead_code', 'company_or_name', 'stage']);

        $matchingClients = Client::query()
            ->where('display_name', $lead->company_or_name)
            ->limit(5)
            ->get(['id', 'client_code', 'display_name']);

        return Inertia::render('crm/leads/show', [
            'lead' => $lead,
            'stages' => PipelineStage::query()->where('pipeline_key', 'leads_provisional')->where('is_active', true)->orderBy('sort_order')->get(),
            'industries' => Industry::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']),
            'users' => User::query()->where('account_status', 'active')->orderBy('name')->get(['id', 'name']),
            'potentialDuplicates' => $potentialDuplicates,
            'matchingClients' => $matchingClients,
            'history' => AuditLog::query()->where('resource_type', Lead::class)->where('resource_id', $lead->id)->with('actor:id,name')->latest()->limit(30)->get(),
            'checklistItems' => $lead->checklistItems()
                ->with([
                    'document:id,uuid,reference_no,title,status,current_version_no',
                    'document.versions:id,document_id,version_no,original_filename,mime_type,size_bytes,sha256_hash,scan_status,uploaded_by,created_at',
                    'document.versions.uploader:id,name',
                    'document.reviews:id,document_id,document_version_id,reviewer_id,decision,remarks,reviewed_at',
                    'document.reviews.reviewer:id,name',
                    'receiver:id,name',
                    'verifier:id,name',
                ])
                ->orderBy('is_superseded')
                ->orderBy('id')
                ->get(),
            'checklistSummary' => $checklistService->summarizeLeadChecklist($lead),
            'endorsementMissingCount' => $lead->checklistItems()
                ->where('is_superseded', false)
                ->where('pack_group', 'endorsement')
                ->where('requirement_level', 'required')
                ->whereNotIn('status', ['received', 'verified', 'not_applicable'])
                ->count(),
            'canVerifyChecklist' => $request->user()?->can('documents.review') || $request->user()?->can('documents.reject'),
            'canOverrideIncompleteConversion' => $this->canOverrideIncompleteConversion($request->user()),
            'approvalRequiredCatalogItemIds' => $lead->converted_opportunity_id
                ? ApplicationChecklistItem::query()
                    ->where('loan_application_id', $lead->converted_opportunity_id)
                    ->where('is_required_for_approval', true)
                    ->pluck('requirement_catalog_item_id')
                    ->all()
                : [],
        ]);
    }

    public function store(
        Request $request,
        AuditLogger $auditLogger,
        IndustryChecklistService $checklistService,
        ClientService $clientService,
    ): RedirectResponse {
        abort_unless($request->user()?->can('crm.create'), 403);

        $validated = $request->validate([
            'first_name' => ['nullable', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'company_or_name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'lead_source' => ['required', 'string', 'max:40'],
            'referring_agent_name' => ['nullable', 'string', 'max:255'],
            'industry_id' => ['nullable', 'integer', 'exists:industries,id'],
            'business_entity_type' => ['nullable', 'string', 'max:40'],
            'business_address' => ['nullable', 'string', 'max:255'],
            'estimated_amount' => ['nullable', 'numeric', 'min:0'],
            'loan_purpose' => ['nullable', 'string', 'max:255'],
            'priority' => ['nullable', 'in:low,normal,high,urgent'],
            'next_follow_up_at' => ['nullable', 'date'],
            'stage' => ['nullable', 'string', 'max:40'],
            'first_call_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $salesDept = Department::query()->where('code', 'DEPT-SALES')->first();

        $lead = DB::transaction(function () use ($validated, $request, $salesDept, $clientService, $auditLogger, $checklistService): Lead {
            $lead = Lead::query()->create([
                ...$validated,
                'stage' => $validated['stage'] ?? 'new',
                'stage_entered_at' => now(),
                'priority' => $validated['priority'] ?? 'normal',
                'assigned_cro_id' => $request->user()->id,
                'assigned_department_id' => $salesDept?->id,
            ]);

            $client = $this->findOrCreateLeadContact($lead, $request->user(), $clientService);
            $lead->forceFill(['converted_client_id' => $client->id])->save();

            $auditLogger->log('crm_lead.created', Lead::class, $lead->id, null, [
                'lead_code' => $lead->lead_code,
                'converted_client_id' => $client->id,
            ], $request->user());

            if ($lead->industry_id) {
                $checklistService->syncLeadChecklist($lead, $lead->industry_id, $request->user(), false);
            }

            return $lead;
        });

        return back()->with('status', "Lead {$lead->lead_code} created and added to Contacts.");
    }

    public function update(Request $request, Lead $lead, AuditLogger $auditLogger, IndustryChecklistService $checklistService): RedirectResponse
    {
        abort_unless($request->user()?->can('crm.update'), 403);
        $this->authorizeLeadMutation($request->user(), $lead);

        $validated = $request->validate([
            'first_name' => ['nullable', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'company_or_name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'business_address' => ['nullable', 'string', 'max:255'],
            'industry_id' => ['nullable', 'integer', 'exists:industries,id'],
            'business_entity_type' => ['nullable', 'string', 'max:40'],
            'business_entity_type' => ['nullable', 'string', 'max:40'],
            'lead_source' => ['nullable', 'string', 'max:80'],
            'estimated_amount' => ['nullable', 'numeric', 'min:0'],
            'loan_purpose' => ['nullable', 'string', 'max:255'],
            'priority' => ['nullable', 'in:low,normal,high,urgent'],
            'assigned_cro_id' => ['nullable', 'exists:users,id'],
            'next_follow_up_at' => ['nullable', 'date'],
            'first_call_notes' => ['nullable', 'string', 'max:2000'],
            'borrowing_data_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $previousIndustryId = $lead->industry_id;

        $lead->update([
            ...$validated,
            'version_lock' => (int) $lead->version_lock + 1,
        ]);

        if ($lead->converted_client_id && ! $lead->converted_opportunity_id) {
            Client::query()->whereKey($lead->converted_client_id)->update([
                'display_name' => $lead->company_or_name,
                'email' => $lead->email,
                'phone' => $lead->phone,
                'assigned_cro_id' => $lead->assigned_cro_id,
            ]);
        }

        if (array_key_exists('industry_id', $validated) && (int) $previousIndustryId !== (int) $lead->industry_id) {
            $checklistService->syncLeadChecklist($lead, $lead->industry_id, $request->user(), true);
        }

        $auditLogger->log('crm_lead.updated', Lead::class, $lead->id, null, ['lead_code' => $lead->lead_code], $request->user());

        return back()->with('status', "Lead {$lead->lead_code} updated.");
    }

    public function updateStage(Request $request, Lead $lead, PipelineTransitionService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('crm.update'), 403);
        $this->authorizeLeadMutation($request->user(), $lead);

        $validated = $request->validate([
            'stage' => ['required', 'string', 'max:40'],
            'version_lock' => ['nullable', 'integer'],
            'lost_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $service->transitionLead(
                $lead,
                $validated['stage'],
                $request->user(),
                $validated['version_lock'] ?? null,
                $validated['lost_reason'] ?? null,
            );
        } catch (LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Lead stage updated.');
    }

    public function convertToClient(Request $request, Lead $lead, ClientService $clientService, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()?->can('crm.convert'), 403);
        $this->authorizeLeadMutation($request->user(), $lead);

        if ($lead->converted_client_id) {
            if ($lead->stage !== 'converted') {
                $lead->update(['stage' => 'converted', 'stage_entered_at' => now()]);
                $auditLogger->log('crm_lead.converted', Lead::class, $lead->id, null, ['client_id' => $lead->converted_client_id], $request->user());
            }

            return redirect()->route('clients.show', $lead->converted_client_id);
        }

        $client = $clientService->createClient([
            'client_type' => 'corporate',
            'registered_name' => $lead->company_or_name,
            'email' => $lead->email,
            'mobile_number' => $lead->phone,
            'industry_id' => $lead->industry_id,
            'assigned_cro_id' => $lead->assigned_cro_id ?? $request->user()->id,
        ], $request->user());

        $lead->update([
            'converted_client_id' => $client->id,
            'stage' => 'converted',
        ]);

        $auditLogger->log('crm_lead.converted', Lead::class, $lead->id, null, ['client_id' => $client->id], $request->user());

        return redirect()->route('clients.show', $client)->with('status', "Lead converted to client {$client->client_code}.");
    }

    public function convertToOpportunity(Request $request, Lead $lead, PipelineTransitionService $service): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor?->can('crm.convert') || $this->canOverrideIncompleteConversion($actor), 403);
        $this->authorizeLeadMutation($actor, $lead);

        $validated = $request->validate([
            'allow_incomplete_requirements' => ['sometimes', 'boolean'],
            'requirement_override_reason' => ['nullable', 'string', 'max:2000', 'required_if:allow_incomplete_requirements,1'],
        ]);

        $overrideReason = ($validated['allow_incomplete_requirements'] ?? false)
            ? trim((string) ($validated['requirement_override_reason'] ?? ''))
            : null;

        if ($overrideReason !== null && ! $this->canOverrideIncompleteConversion($actor)) {
            return back()->with('error', 'Only the CEO or COO may approve conversion while required initial requirements remain incomplete.');
        }

        try {
            $opportunity = $service->convertLeadToOpportunity($lead, $actor, $overrideReason);
        } catch (LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('opportunities.show', $opportunity)
            ->with('status', "Lead converted to Opportunity {$opportunity->application_no}.");
    }

    private function canOverrideIncompleteConversion(?User $user): bool
    {
        return $user instanceof User
            && $user->hasAnyRole(['Chief Executive Officer', 'Chief Operating Officer'])
            && $user->can('approvals.decide');
    }

    public function destroy(Request $request, Lead $lead, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()?->can('crm.update'), 403);
        $this->authorizeLeadMutation($request->user(), $lead);

        $lead->delete();
        $auditLogger->log('crm_lead.archived', Lead::class, $lead->id, null, ['lead_code' => $lead->lead_code], $request->user());

        return back()->with('status', "Lead {$lead->lead_code} archived.");
    }

    public function configureStage(Request $request, PipelineStage $pipelineStage, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()?->can('workflows.update') || $request->user()?->can('settings.manage'), 403);

        $validated = $request->validate([
            'label' => ['required', 'string', 'max:80'],
            'color' => ['required', 'string', 'max:32'],
            'sort_order' => ['required', 'integer', 'min:1'],
            'is_active' => ['boolean'],
        ]);

        $pipelineStage->update($validated);
        $auditLogger->log('pipeline_stage.updated', PipelineStage::class, $pipelineStage->id, null, $validated, $request->user());

        return back()->with('status', "Stage {$pipelineStage->label} updated.");
    }

    public function previewIndustryChecklist(Request $request, Industry $industry, IndustryChecklistService $service): JsonResponse
    {
        abort_unless($request->user()?->can('crm.view') || $request->user()?->can('industries.manage'), 403);

        return response()->json($service->previewForIndustry($industry->id));
    }

    public function updateChecklistItem(
        Request $request,
        Lead $lead,
        LeadChecklistItem $checklistItem,
        IndustryChecklistService $service,
    ): RedirectResponse {
        abort_unless(
            $request->user()?->can('crm.update')
                || $request->user()?->can('documents.review')
                || $request->user()?->can('documents.reject'),
            403,
        );
        $this->authorizeChecklistMutation($request->user(), $lead);

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:pending,received,verified,not_applicable,rejected,resubmission_required'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $service->updateChecklistItemStatus(
                $lead,
                $checklistItem,
                $validated['status'],
                $validated['remarks'] ?? null,
                $request->user(),
            );
        } catch (LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', "Requirement {$checklistItem->item_code} updated to {$validated['status']}.");
    }

    public function uploadChecklistDocument(
        Request $request,
        Lead $lead,
        LeadChecklistItem $checklistItem,
        IndustryChecklistService $service,
    ): RedirectResponse {
        abort_unless($request->user()?->can('crm.update') || $request->user()?->can('documents.upload'), 403);
        $this->authorizeLeadMutation($request->user(), $lead);

        $validated = $request->validate([
            'file' => ['required', 'file', 'max:10240'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $service->uploadDocumentForChecklistItem(
                $lead,
                $checklistItem,
                $request->file('file'),
                $validated['remarks'] ?? null,
                $request->user(),
            );
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', "Document uploaded for {$checklistItem->item_code}.");
    }

    public function downloadChecklistDocument(
        Request $request,
        Lead $lead,
        LeadChecklistItem $checklistItem,
        PrivateDocumentService $privateDocumentService,
    ): StreamedResponse {
        abort_unless($request->user()?->can('documents.download') || $request->user()?->can('crm.view'), 403);
        abort_unless((int) $checklistItem->lead_id === (int) $lead->id && $checklistItem->document !== null, 404);

        return $privateDocumentService->download($checklistItem->document, $request->user(), (string) $request->ip());
    }

    public function previewChecklistDocument(
        Request $request,
        Lead $lead,
        LeadChecklistItem $checklistItem,
        PrivateDocumentService $privateDocumentService,
    ): StreamedResponse {
        abort_unless($request->user()?->can('documents.view') || $request->user()?->can('crm.view'), 403);
        abort_unless((int) $checklistItem->lead_id === (int) $lead->id && $checklistItem->document !== null, 404);

        return $privateDocumentService->preview($checklistItem->document, $request->user(), (string) $request->ip());
    }

    private function authorizeLeadMutation(?User $user, Lead $lead): void
    {
        // Board visibility is global, but record mutations remain scoped to the
        // assigned officer. Supervisory executive roles retain their existing
        // oversight authority; the technical Developer role does not bypass it.
        $canSupervise = $user?->hasAnyRole([
            'Sales Manager',
            'Chief Executive Officer',
            'Chief Operating Officer',
        ]) ?? false;

        abort_unless(
            $user instanceof User
                && ($canSupervise || (int) $lead->assigned_cro_id === (int) $user->id),
            403,
            'Only the assigned officer or an authorized supervisor may update this Lead.',
        );
    }

    private function authorizeChecklistMutation(?User $user, Lead $lead): void
    {
        // Document reviewers may update checklist evidence across the board;
        // ordinary record edits remain restricted to the assigned officer or
        // an authorized CRM supervisor.
        if ($user instanceof User && ($user->can('documents.review') || $user->can('documents.reject'))) {
            return;
        }

        $this->authorizeLeadMutation($user, $lead);
    }

    private function findOrCreateLeadContact(Lead $lead, User $actor, ClientService $clientService): Client
    {
        $email = trim((string) $lead->email);
        $phone = trim((string) $lead->phone);

        $existing = null;
        if ($email !== '' || $phone !== '') {
            $existing = Client::query()
                ->where(function ($q) use ($email, $phone): void {
                    if ($email !== '') {
                        $q->whereRaw('LOWER(email) = ?', [strtolower($email)]);
                    }
                    if ($phone !== '') {
                        $method = $email !== '' ? 'orWhere' : 'where';
                        $q->{$method}('phone', $phone);
                    }
                })
                ->first();
        }

        if ($existing) {
            return $existing;
        }

        $contactName = trim((string) ($lead->contact_person ?: trim("{$lead->first_name} {$lead->last_name}")));

        return $clientService->createClient([
            'client_type' => 'corporate',
            'registered_name' => $lead->company_or_name,
            'business_type' => $lead->business_entity_type,
            'business_address' => $lead->business_address,
            'email' => $email !== '' ? $email : null,
            'phone' => $phone !== '' ? $phone : null,
            'assigned_cro_id' => $lead->assigned_cro_id ?? $actor->id,
            'assigned_department_id' => $lead->assigned_department_id,
            'representatives' => $contactName !== ''
                ? [['full_name' => $contactName, 'email' => $email !== '' ? $email : null, 'phone' => $phone !== '' ? $phone : null]]
                : [],
        ], $actor);
    }
}
