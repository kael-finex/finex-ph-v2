<?php

namespace App\Http\Controllers\CRM;

use App\Domain\Audit\AuditLogger;
use App\Domain\Clients\ClientService;
use App\Domain\Pipeline\PipelineTransitionService;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Department;
use App\Models\Industry;
use App\Models\Lead;
use App\Models\PipelineStage;
use App\Models\User;
use App\Models\UserViewPreference;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;

class CrmLeadController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('crm.view'), 403);

        $search = trim((string) $request->query('search', ''));
        $stageFilter = trim((string) $request->query('stage', ''));

        $leads = Lead::query()
            ->with([
                'assignedCro:id,name',
                'assignedDepartment:id,code,name',
                'industry:id,code,name',
                'convertedClient:id,client_code,display_name',
                'convertedOpportunity:id,application_no,opportunity_stage',
            ])
            ->when($search !== '', fn ($q) => $q->where(fn ($s) => $s
                ->where('lead_code', 'like', "%{$search}%")
                ->orWhere('company_or_name', 'like', "%{$search}%")
                ->orWhere('contact_person', 'like', "%{$search}%")))
            ->when($stageFilter !== '', fn ($q) => $q->where('stage', $stageFilter))
            ->latest('id')
            ->paginate(100)
            ->withQueryString();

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
            'filters' => ['search' => $search, 'stage' => $stageFilter],
            'preferredView' => $pref?->default_view ?? 'kanban',
            'canConfigureStages' => $request->user()?->can('workflows.update') || $request->user()?->can('settings.manage'),
        ]);
    }

    public function show(Request $request, Lead $lead): Response
    {
        abort_unless($request->user()?->can('crm.view'), 403);

        $lead->load([
            'assignedCro:id,name',
            'assignedDepartment:id,code,name',
            'industry:id,code,name',
            'convertedClient:id,client_code,display_name',
            'convertedOpportunity:id,application_no,opportunity_stage',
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
        ]);
    }

    public function store(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()?->can('crm.create'), 403);

        $validated = $request->validate([
            'company_or_name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'lead_source' => ['required', 'string', 'max:40'],
            'referring_agent_name' => ['nullable', 'string', 'max:255'],
            'industry_id' => ['nullable', 'integer', 'exists:industries,id'],
            'business_address' => ['nullable', 'string', 'max:255'],
            'estimated_amount' => ['nullable', 'numeric', 'min:0'],
            'loan_purpose' => ['nullable', 'string', 'max:255'],
            'priority' => ['nullable', 'in:low,normal,high,urgent'],
            'next_follow_up_at' => ['nullable', 'date'],
            'stage' => ['nullable', 'string', 'max:40'],
            'first_call_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $salesDept = Department::query()->where('code', 'DEPT-SALES')->first();

        $lead = Lead::query()->create([
            ...$validated,
            'stage' => $validated['stage'] ?? 'lead',
            'priority' => $validated['priority'] ?? 'normal',
            'assigned_cro_id' => $request->user()->id,
            'assigned_department_id' => $salesDept?->id,
        ]);

        $auditLogger->log('crm_lead.created', Lead::class, $lead->id, null, ['lead_code' => $lead->lead_code], $request->user());

        return back()->with('status', "Lead {$lead->lead_code} created.");
    }

    public function update(Request $request, Lead $lead, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()?->can('crm.update'), 403);

        $validated = $request->validate([
            'company_or_name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'business_address' => ['nullable', 'string', 'max:255'],
            'estimated_amount' => ['nullable', 'numeric', 'min:0'],
            'loan_purpose' => ['nullable', 'string', 'max:255'],
            'priority' => ['nullable', 'in:low,normal,high,urgent'],
            'assigned_cro_id' => ['nullable', 'exists:users,id'],
            'next_follow_up_at' => ['nullable', 'date'],
            'first_call_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $lead->update([
            ...$validated,
            'version_lock' => (int) $lead->version_lock + 1,
        ]);

        $auditLogger->log('crm_lead.updated', Lead::class, $lead->id, null, ['lead_code' => $lead->lead_code], $request->user());

        return back()->with('status', "Lead {$lead->lead_code} updated.");
    }

    public function updateStage(Request $request, Lead $lead, PipelineTransitionService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('crm.update'), 403);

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
        abort_unless($request->user()?->can('crm.update'), 403);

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
}
