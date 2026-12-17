<?php

namespace App\Http\Controllers\CRM;

use App\Domain\Audit\AuditLogger;
use App\Domain\Clients\ClientService;
use App\Domain\Documents\PrivateDocumentService;
use App\Domain\Lending\DocumentProgressService;
use App\Domain\Lending\IndustryChecklistService;
use App\Domain\Pipeline\PipelineTransitionService;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Department;
use App\Models\Industry;
use App\Models\Lead;
use App\Models\LeadChecklistItem;
use App\Models\PipelineStage;
use App\Models\User;
use App\Models\UserViewPreference;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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
        $restrictedUser = $this->isRestrictedLeadUser($request->user());

        $leads = Lead::query()
            ->with([
                'assignedCro:id,name',
                'assignedDepartment:id,code,name',
                'industry:id,code,name',
                'convertedClient:id,client_code,display_name',
                'convertedOpportunity:id,application_no,opportunity_stage',
                'convertedByUser:id,name',
            ])
            ->when($outcomeFilter === 'active', fn ($q) => $q->where('stage', '!=', 'lost'))
            ->when($outcomeFilter === 'converted', fn ($q) => $q->where('stage', 'converted'))
            ->when($outcomeFilter === 'lost', fn ($q) => $q->where('stage', 'lost'))
            ->when($restrictedUser, fn ($q) => $q->where('assigned_cro_id', $request->user()->id))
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
        $leads->getCollection()->transform(function (Lead $lead) use ($progressMap): Lead {
            $summary = $progressMap[$lead->id] ?? null;
            $overall = $summary['overall'] ?? ['total' => 0, 'collected' => 0, 'verified' => 0, 'missing' => 0, 'percent' => 0, 'verified_percent' => 0];
            $lead->setAttribute('progress', $overall);
            $lead->setAttribute('checklist_total_count', $overall['total']);
            $lead->setAttribute('checklist_collected_count', $overall['collected']);
            $lead->setAttribute('checklist_verified_count', $overall['verified']);
            $lead->setAttribute('checklist_pending_count', $overall['missing']);

            return $lead;
        });

        $stages = PipelineStage::query()
            ->where('pipeline_key', 'leads_provisional')
            ->where('is_active', true)
            ->whereNull('archived_at')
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
            'canConfigureStages' => $request->user()?->hasRole('Developer'),
        ]);
    }

    public function show(Request $request, Lead $lead, IndustryChecklistService $checklistService): Response
    {
        abort_unless($request->user()?->can('crm.view'), 403);
        $this->authorizeLeadRecord($request->user(), $lead);

        $lead->load([
            'assignedCro:id,name',
            'assignedDepartment:id,code,name',
            'industry:id,code,name',
            'convertedClient:id,client_code,display_name',
            'convertedOpportunity:id,application_no,opportunity_stage',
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
            'conversionBlockers' => array_values(array_filter([
                $lead->stage !== 'complete' ? 'Lead must be in Initial Requirements Completed before conversion.' : null,
                ...$lead->checklistItems()->where('is_superseded', false)->where('pack_group', 'endorsement')->where('requirement_level', 'required')->where('status', 'pending')->pluck('title')->map(fn ($title) => "Missing or uncollected requirement: {$title}")->all(),
                ...$lead->checklistItems()->where('is_superseded', false)->whereIn('status', ['rejected', 'resubmission_required'])->pluck('title')->map(fn ($title) => "Rejected requirement needs replacement: {$title}")->all(),
            ])),
            'canVerifyChecklist' => $request->user()?->can('documents.review') || $request->user()?->can('documents.reject'),
        ]);
    }

    public function store(Request $request, AuditLogger $auditLogger, IndustryChecklistService $checklistService): RedirectResponse
    {
        abort_unless($request->user()?->can('crm.create'), 403);

        $request->merge($this->normalizeLeadInput($request));
        $validated = $request->validate([
            'pipeline_key' => ['nullable', 'in:leads_provisional,opportunities'],
            'first_name' => ['nullable', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'company_or_name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'regex:/^(?:\+?\d[\d\s().-]{6,24})$/'],
            'lead_source' => ['required', 'string', 'max:40'],
            'referring_agent_name' => ['nullable', 'string', 'max:255'],
            'industry_id' => ['nullable', 'integer', 'exists:industries,id'],
            'business_entity_type' => ['nullable', 'string', 'max:40'],
            'business_address' => ['nullable', 'string', 'max:255'],
            'estimated_amount' => ['nullable', 'regex:/^\d+(?:\.\d{1,2})?$/', 'numeric', 'min:0', 'max:999999999999.99'],
            'loan_purpose' => ['nullable', 'string', 'max:255'],
            'priority' => ['nullable', 'in:low,normal,high,urgent'],
            'next_follow_up_at' => ['nullable', 'date_format:Y-m-d\\TH:i', 'after_or_equal:now'],
            'stage' => ['nullable', 'string', 'max:40'],
            'first_call_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $salesDept = Department::query()->where('code', 'DEPT-SALES')->first();

        $lead = Lead::query()->create([
            ...$validated,
            'stage' => $validated['stage'] ?? 'new',
            'stage_entered_at' => now(),
            'priority' => $validated['priority'] ?? 'normal',
            'assigned_cro_id' => $request->user()->id,
            'assigned_department_id' => $salesDept?->id,
        ]);

        $auditLogger->log('crm_lead.created', Lead::class, $lead->id, null, ['lead_code' => $lead->lead_code], $request->user());

        if ($lead->industry_id) {
            $checklistService->syncLeadChecklist($lead, $lead->industry_id, $request->user(), false);
        }

        return back()->with('status', "Lead {$lead->lead_code} created.");
    }

    public function update(Request $request, Lead $lead, AuditLogger $auditLogger, IndustryChecklistService $checklistService): RedirectResponse
    {
        abort_unless($request->user()?->can('crm.update'), 403);
        $this->authorizeLeadRecord($request->user(), $lead);

        $request->merge($this->normalizeLeadInput($request));
        $validated = $request->validate([
            'first_name' => ['nullable', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'company_or_name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'regex:/^(?:\+?\d[\d\s().-]{6,24})$/'],
            'business_address' => ['nullable', 'string', 'max:255'],
            'industry_id' => ['nullable', 'integer', 'exists:industries,id'],
            'business_entity_type' => ['nullable', 'string', 'max:40'],
            'business_entity_type' => ['nullable', 'string', 'max:40'],
            'lead_source' => ['nullable', 'string', 'max:80'],
            'estimated_amount' => ['nullable', 'regex:/^\d+(?:\.\d{1,2})?$/', 'numeric', 'min:0', 'max:999999999999.99'],
            'loan_purpose' => ['nullable', 'string', 'max:255'],
            'priority' => ['nullable', 'in:low,normal,high,urgent'],
            'assigned_cro_id' => ['nullable', 'exists:users,id'],
            'next_follow_up_at' => ['nullable', 'date_format:Y-m-d\\TH:i', 'after_or_equal:now'],
            'first_call_notes' => ['nullable', 'string', 'max:2000'],
            'borrowing_data_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $previousIndustryId = $lead->industry_id;

        $lead->update([
            ...$validated,
            'version_lock' => (int) $lead->version_lock + 1,
        ]);

        if (array_key_exists('industry_id', $validated) && (int) $previousIndustryId !== (int) $lead->industry_id) {
            $checklistService->syncLeadChecklist($lead, $lead->industry_id, $request->user(), true);
        }

        $auditLogger->log('crm_lead.updated', Lead::class, $lead->id, null, ['lead_code' => $lead->lead_code], $request->user());

        return back()->with('status', "Lead {$lead->lead_code} updated.");
    }

    public function updateStage(Request $request, Lead $lead, PipelineTransitionService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('crm.update'), 403);
        $this->authorizeLeadRecord($request->user(), $lead);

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

        if ($lead->converted_client_id) {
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
        abort_unless($request->user()?->can('crm.convert'), 403);

        try {
            $opportunity = $service->convertLeadToOpportunity($lead, $request->user());
        } catch (LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('opportunities.show', $opportunity)
            ->with('status', "Lead converted to Opportunity {$opportunity->application_no}.");
    }

    public function destroy(Request $request, Lead $lead, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()?->can('crm.delete'), 403);
        $this->authorizeLeadRecord($request->user(), $lead);
        if ($lead->converted_client_id || $lead->converted_opportunity_id) {
            abort(422, 'Converted leads cannot be deleted; archive them through the approved retention process.');
        }
        $validated = $request->validate(['deletion_reason' => ['required', 'string', 'min:5', 'max:1000']]);

        $lead->forceFill(['deleted_by' => $request->user()->id])->save();
        $lead->delete();
        $auditLogger->log('crm_lead.archived', Lead::class, $lead->id, null, ['lead_code' => $lead->lead_code, 'reason' => $validated['deletion_reason']], $request->user());

        return back()->with('status', "Lead {$lead->lead_code} archived.");
    }

    public function restore(Request $request, int $leadId, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()?->can('crm.delete'), 403);
        $lead = Lead::withTrashed()->findOrFail($leadId);
        $lead->restore();
        $lead->forceFill(['deleted_by' => null])->save();
        $auditLogger->log('crm_lead.restored', Lead::class, $lead->id, null, ['lead_code' => $lead->lead_code], $request->user());

        return back()->with('status', "Lead {$lead->lead_code} restored.");
    }

    private function normalizeLeadInput(Request $request): array
    {
        return [
            'first_name' => trim((string) $request->input('first_name', '')) ?: null,
            'last_name' => trim((string) $request->input('last_name', '')) ?: null,
            'email' => trim((string) $request->input('email', '')) ?: null,
            'phone' => trim((string) $request->input('phone', '')) ?: null,
            'estimated_amount' => preg_replace('/[,\s]/', '', (string) $request->input('estimated_amount', '')) ?: null,
        ];
    }

    public function configureStage(Request $request, PipelineStage $pipelineStage, AuditLogger $auditLogger): RedirectResponse
    {
        $this->assertPipelineConfigurator($request);

        $validated = $request->validate([
            'label' => ['required', 'string', 'max:80'],
            'color' => ['required', 'string', 'max:32'],
            'sort_order' => ['required', 'integer', 'min:1'],
            'is_active' => ['boolean'],
            'description' => ['nullable', 'string', 'max:2000'],
            'required_remarks' => ['boolean'],
            'turnaround_hours' => ['nullable', 'integer', 'min:1', 'max:8760'],
            'allowed_transitions' => ['nullable', 'array'],
            'allowed_transitions.*' => ['string', 'max:40'],
        ]);

        if ($pipelineStage->is_protected && isset($validated['label']) && $validated['label'] !== $pipelineStage->label) {
            abort(422, 'Protected stages retain their official label.');
        }

        $pipelineStage->update($validated);
        $auditLogger->log('pipeline_stage.updated', PipelineStage::class, $pipelineStage->id, null, $validated, $request->user());

        return back()->with('status', "Stage {$pipelineStage->label} updated.");
    }

    public function storeStage(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $this->assertPipelineConfigurator($request);
        $validated = $request->validate([
            'pipeline_key' => ['nullable', 'in:leads_provisional,opportunities'],
            'label' => ['required', 'string', 'max:80'],
            'color' => ['required', 'string', 'max:32'],
            'description' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:1'],
            'required_remarks' => ['boolean'],
            'turnaround_hours' => ['nullable', 'integer', 'min:1', 'max:8760'],
            'allowed_transitions' => ['nullable', 'array'],
            'allowed_transitions.*' => ['string', 'max:40'],
        ]);
        $pipelineKey = $validated['pipeline_key'] ?? 'leads_provisional';
        $stageKey = Str::slug($validated['label'], '_');
        if (PipelineStage::query()->where('pipeline_key', $pipelineKey)->where('stage_key', $stageKey)->exists()) {
            return back()->withErrors(['label' => 'A stage with this semantic key already exists.']);
        }
        $stage = PipelineStage::query()->create([
            'pipeline_key' => $pipelineKey, 'stage_key' => $stageKey, 'label' => $validated['label'],
            'color' => $validated['color'], 'sort_order' => $validated['sort_order'] ?? ((int) PipelineStage::query()->where('pipeline_key', $pipelineKey)->max('sort_order') + 1),
            'is_active' => true, 'is_provisional' => true, 'classification' => 'custom', 'is_protected' => false,
            'description' => $validated['description'] ?? null, 'required_remarks' => $validated['required_remarks'] ?? false,
            'turnaround_hours' => $validated['turnaround_hours'] ?? null,
            'allowed_transitions' => $validated['allowed_transitions'] ?? [],
        ]);
        $auditLogger->log('pipeline_stage.created', PipelineStage::class, $stage->id, null, $stage->only(['pipeline_key', 'stage_key', 'label']), $request->user());

        return back()->with('status', "Stage {$stage->label} created.");
    }

    public function archiveStage(Request $request, PipelineStage $pipelineStage, AuditLogger $auditLogger): RedirectResponse
    {
        $this->assertPipelineConfigurator($request);
        if ($pipelineStage->is_protected || $pipelineStage->stage_key === 'lost') {
            abort(422, 'Protected lifecycle stages cannot be archived.');
        }
        $affected = Lead::query()->where('stage', $pipelineStage->stage_key)->count();
        if ($affected > 0) {
            abort(422, "Stage contains {$affected} lead(s); choose a destination and use the migration workflow.");
        }
        $pipelineStage->update(['is_active' => false, 'archived_at' => now()]);
        $auditLogger->log('pipeline_stage.archived', PipelineStage::class, $pipelineStage->id, null, ['stage_key' => $pipelineStage->stage_key], $request->user());

        return back()->with('status', "Stage {$pipelineStage->label} archived.");
    }

    public function migrateAndArchiveStage(Request $request, PipelineStage $pipelineStage, AuditLogger $auditLogger): RedirectResponse
    {
        $this->assertPipelineConfigurator($request);
        if ($pipelineStage->is_protected || $pipelineStage->stage_key === 'lost') {
            abort(422, 'Protected lifecycle stages cannot be archived.');
        }
        $validated = $request->validate(['destination_stage' => ['required', 'string', 'max:40'], 'confirm' => ['accepted']]);
        if ($validated['destination_stage'] === $pipelineStage->stage_key) {
            abort(422, 'Destination stage must differ from the archived stage.');
        }

        return DB::transaction(function () use ($request, $pipelineStage, $validated, $auditLogger) {
            $destination = PipelineStage::query()->where('pipeline_key', $pipelineStage->pipeline_key)->where('stage_key', $validated['destination_stage'])->where('is_active', true)->firstOrFail();
            $leads = Lead::query()->where('stage', $pipelineStage->stage_key)->lockForUpdate()->get();
            foreach ($leads as $lead) {
                if (is_array($pipelineStage->allowed_transitions) && $pipelineStage->allowed_transitions !== [] && ! in_array($destination->stage_key, $pipelineStage->allowed_transitions, true)) {
                    abort(422, "Lead {$lead->lead_code} cannot transition to the selected destination.");
                }
            }
            foreach ($leads as $lead) {
                $lead->update(['stage' => $destination->stage_key, 'stage_entered_at' => now(), 'version_lock' => (int) $lead->version_lock + 1]);
            }
            $pipelineStage->update(['is_active' => false, 'archived_at' => now()]);
            $auditLogger->log('pipeline_stage.migrated_and_archived', PipelineStage::class, $pipelineStage->id, null, ['destination_stage' => $destination->stage_key, 'affected_records' => $leads->count()], $request->user());

            return back()->with('status', "Migrated {$leads->count()} lead(s) and archived {$pipelineStage->label}.");
        });
    }

    public function restoreStage(Request $request, PipelineStage $pipelineStage, AuditLogger $auditLogger): RedirectResponse
    {
        $this->assertPipelineConfigurator($request);
        $pipelineStage->update(['is_active' => true, 'archived_at' => null]);
        $auditLogger->log('pipeline_stage.restored', PipelineStage::class, $pipelineStage->id, null, ['stage_key' => $pipelineStage->stage_key], $request->user());

        return back()->with('status', "Stage {$pipelineStage->label} restored.");
    }

    private function assertPipelineConfigurator(Request $request): void
    {
        abort_unless($request->user()?->hasRole('Developer'), 403);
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
        $this->authorizeLeadRecord($request->user(), $lead);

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
        $this->authorizeLeadRecord($request->user(), $lead);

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
        $this->authorizeLeadRecord($request->user(), $lead);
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
        $this->authorizeLeadRecord($request->user(), $lead);
        abort_unless((int) $checklistItem->lead_id === (int) $lead->id && $checklistItem->document !== null, 404);

        return $privateDocumentService->preview($checklistItem->document, $request->user(), (string) $request->ip());
    }

    private function isRestrictedLeadUser(?User $user): bool
    {
        return $user !== null
            && $user->hasRole('User')
            && ! $user->hasAnyRole([
                'Client Relations Officer',
                'Sales Manager',
                'Chief Executive Officer',
                'Chief Operating Officer',
                'Developer',
                'System Administrator',
            ]);
    }

    private function authorizeLeadRecord(?User $user, Lead $lead): void
    {
        if ($this->isRestrictedLeadUser($user)) {
            abort_unless((int) $lead->assigned_cro_id === (int) $user?->id, 403, 'You may only access Leads assigned to you.');
        }
    }
}
