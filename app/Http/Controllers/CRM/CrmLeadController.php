<?php

namespace App\Http\Controllers\CRM;

use App\Domain\Audit\AuditLogger;
use App\Domain\Clients\ClientService;
use App\Http\Controllers\Controller;
use App\Models\Industry;
use App\Models\Lead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CrmLeadController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('crm.view'), 403);

        $search = trim((string) $request->query('search', ''));

        $leads = Lead::query()
            ->with(['assignedCro:id,name', 'industry:id,code,name', 'convertedClient:id,client_code,display_name'])
            ->when($search !== '', fn ($q) => $q->where(fn ($s) => $s->where('lead_code', 'like', "%{$search}%")->orWhere('company_or_name', 'like', "%{$search}%")))
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        return Inertia::render('crm/leads/index', [
            'leads' => $leads,
            'industries' => Industry::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']),
            'filters' => ['search' => $search],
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
            'estimated_amount' => ['nullable', 'numeric', 'min:0'],
            'first_call_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $lead = Lead::query()->create([
            ...$validated,
            'stage' => 'new',
            'assigned_cro_id' => $request->user()->id,
        ]);

        $auditLogger->log('crm_lead.created', Lead::class, $lead->id, null, ['lead_code' => $lead->lead_code], $request->user());

        return back()->with('status', "Lead {$lead->lead_code} created.");
    }

    public function updateStage(Request $request, Lead $lead, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()?->can('crm.update'), 403);

        $validated = $request->validate([
            'stage' => ['required', 'in:new,contacted,qualified,interview_completed,converted,lost'],
        ]);

        $prev = $lead->stage;
        $lead->update(['stage' => $validated['stage']]);
        $auditLogger->log('crm_lead.stage_updated', Lead::class, $lead->id, ['stage' => $prev], ['stage' => $validated['stage']], $request->user());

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
            'phone' => $lead->phone,
            'assigned_cro_id' => $lead->assigned_cro_id ?? $request->user()->id,
        ], $request->user());

        $lead->update([
            'stage' => 'converted',
            'converted_client_id' => $client->id,
        ]);

        $auditLogger->log('crm_lead.converted_to_client', Lead::class, $lead->id, null, ['client_id' => $client->id], $request->user());

        return redirect()->route('clients.show', $client)->with('status', "Lead {$lead->lead_code} converted to Client {$client->client_code}.");
    }
}
