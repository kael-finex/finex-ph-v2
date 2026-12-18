<?php

namespace App\Http\Controllers\Lending;

use App\Domain\Audit\AuditLogger;
use App\Domain\Clients\ClientService;
use App\Domain\Documents\DocumentAuthorizationService;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\CommunicationTemplate;
use App\Models\Conversation;
use App\Models\Document;
use App\Models\Industry;
use App\Models\Lead;
use App\Models\LoanAccount;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ClientController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Client::class);

        $search = trim((string) $request->query('search', ''));
        $type = trim((string) $request->query('type', ''));
        $croId = $request->integer('cro_id') ?: null;
        $statusFilter = trim((string) $request->query('status', ''));
        $sort = (string) $request->query('sort', 'id');
        $dir = strtolower((string) $request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        $clients = Client::query()
            ->with(['individualBorrower', 'corporateClient', 'assignedCro:id,name', 'duplicateOf:id,client_code,display_name'])
            ->withCount([
                'loanApplications as active_opportunities_count' => fn ($q) => $q->whereNull('disbursed_outcome'),
            ])
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('client_code', 'like', "%{$search}%")
                    ->orWhere('display_name', 'like', "%{$search}%");
            }))
            ->when($type !== '', fn ($q) => $q->where('client_type', $type))
            ->when($croId, fn ($q) => $q->where('assigned_cro_id', $croId))
            ->when($statusFilter === 'flagged', fn ($q) => $q->whereNotNull('duplicate_of_client_id'))
            ->when($sort === 'name', fn ($q) => $q->orderBy('display_name', $dir), fn ($q) => $q->orderBy('id', $dir))
            ->paginate(20)
            ->withQueryString();

        $clientIds = $clients->getCollection()->pluck('id')->all();
        $leadCounts = $clientIds
            ? Lead::query()->whereIn('converted_client_id', $clientIds)->whereNotIn('stage', ['converted', 'lost'])->selectRaw('converted_client_id, count(*) as cnt')->groupBy('converted_client_id')->pluck('cnt', 'converted_client_id')
            : collect();
        $loanCounts = $clientIds
            ? LoanAccount::query()->whereHas('loanApplication', fn ($q) => $q->whereIn('primary_client_id', $clientIds))->get()->groupBy(fn ($a) => $a->loanApplication?->primary_client_id)->map->count()
            : collect();
        $convStats = $clientIds
            ? Conversation::query()->whereIn('client_id', $clientIds)->selectRaw('client_id, SUM(unread_count) as unread_sum, MAX(last_message_at) as last_comm')->groupBy('client_id')->get()->keyBy('client_id')
            : collect();

        $clients->getCollection()->transform(function (Client $c) use ($leadCounts, $loanCounts, $convStats) {
            $c->setAttribute('active_leads_count', (int) ($leadCounts[$c->id] ?? 0));
            $c->setAttribute('active_loans_count', (int) ($loanCounts[$c->id] ?? 0));
            $stat = $convStats->get($c->id);
            $c->setAttribute('unread_conversations_count', (int) ($stat->unread_sum ?? 0));
            $c->setAttribute('last_communication_at', $stat->last_comm ?? null);

            return $c;
        });

        return Inertia::render('lending/clients/index', [
            'clients' => $clients,
            'industries' => Industry::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']),
            'cros' => User::query()->where('account_status', 'active')->orderBy('name')->get(['id', 'name']),
            'filters' => [
                'search' => $search,
                'type' => $type,
                'cro_id' => $croId,
                'status' => $statusFilter,
                'sort' => $sort,
                'dir' => $dir,
            ],
            'canCreate' => $request->user()?->can('clients.create') ?? false,
            'canEdit' => $request->user()?->can('clients.update') ?? false,
            'canDelete' => $request->user()?->can('clients.update') || $request->user()?->hasAnyRole(['Developer', 'Sales Manager']),
        ]);
    }

    public function store(Request $request, ClientService $service): RedirectResponse
    {
        $this->authorize('create', Client::class);

        $validated = $request->validate([
            'client_type' => ['required', 'in:individual,corporate'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'first_name' => ['required_if:client_type,individual', 'nullable', 'string', 'max:120'],
            'middle_name' => ['nullable', 'string', 'max:120'],
            'last_name' => ['required_if:client_type,individual', 'nullable', 'string', 'max:120'],
            'suffix' => ['nullable', 'string', 'max:20'],
            'residential_address' => ['nullable', 'string', 'max:500'],
            'employment_status' => ['nullable', 'string', 'max:60'],
            'employer_name' => ['nullable', 'string', 'max:255'],
            'occupation' => ['nullable', 'string', 'max:120'],
            'monthly_income' => ['nullable', 'numeric', 'min:0'],
            'id_type' => ['nullable', 'string', 'max:60'],
            'id_number' => ['nullable', 'string', 'max:60'],
            'registered_name' => ['required_if:client_type,corporate', 'nullable', 'string', 'max:255'],
            'trade_name' => ['nullable', 'string', 'max:255'],
            'registration_number' => ['nullable', 'string', 'max:60'],
            'business_type' => ['nullable', 'string', 'max:60'],
            'industry_code' => ['nullable', 'string', 'max:60'],
            'business_address' => ['nullable', 'string', 'max:500'],
            'years_in_operation' => ['nullable', 'integer', 'min:0', 'max:200'],
            'business_activities' => ['nullable', 'string', 'max:1000'],
        ]);

        $client = $service->createClient($validated, $request->user());

        return redirect()->route('clients.show', $client)->with('status', "Client {$client->client_code} created.");
    }

    public function show(Request $request, Client $client, DocumentAuthorizationService $docAuth): Response
    {
        $this->authorize('view', $client);

        return Inertia::render('lending/clients/show', $this->buildClientWorkspacePayload($request->user(), $client, $docAuth));
    }

    public function update(Request $request, Client $client, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('update', $client);

        $validated = $request->validate([
            'display_name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'assigned_cro_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $prev = $client->only(['display_name', 'email', 'phone', 'assigned_cro_id']);
        $client->update($validated);

        if ($client->corporateClient) {
            $client->corporateClient->update(['registered_name' => $validated['display_name']]);
        }

        $auditLogger->log('client.updated', Client::class, $client->id, $prev, $validated, $request->user());

        return back()->with('status', "Contact [{$client->display_name}] updated.");
    }

    public function workspace(Request $request, Client $client, DocumentAuthorizationService $docAuth): JsonResponse
    {
        $this->authorize('view', $client);

        return response()->json($this->buildClientWorkspacePayload($request->user(), $client, $docAuth));
    }

    public function destroy(Request $request, Client $client, AuditLogger $auditLogger): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && ($user->can('clients.update') || $user->hasAnyRole(['Developer', 'Sales Manager'])), 403);
        $this->authorize('view', $client);

        $hasProtectedDeps = $client->loanApplications()->exists()
            || Lead::query()->where('converted_client_id', $client->id)->exists()
            || Conversation::query()->where('client_id', $client->id)->exists()
            || Document::query()->whereIn('subject_type', [Client::class, 'client'])->where('subject_id', $client->id)->exists();

        if ($hasProtectedDeps) {
            return back()->withErrors([
                'delete' => "Cannot delete [{$client->display_name}]: contact has protected lending, conversation, or document records.",
            ]);
        }

        $client->forceFill(['archived_by' => $user->id])->save();
        $client->delete();

        $auditLogger->log('client.archived', Client::class, $client->id, null, ['client_code' => $client->client_code], $user);

        return back()->with('status', "Contact [{$client->display_name}] archived.");
    }

    public function reviewDuplicate(Request $request, Client $client, ClientService $service): RedirectResponse
    {
        $this->authorize('reviewDuplicates', Client::class);

        $validated = $request->validate([
            'decision' => ['required', 'in:confirmed_unique,merged'],
            'duplicate_of_client_id' => ['nullable', 'integer', 'exists:clients,id'],
        ]);

        $service->reviewDuplicate($client, $validated['decision'], $validated['duplicate_of_client_id'] ?? null, $request->user());

        return back()->with('status', 'Duplicate review status updated.');
    }

    /**
     * @return array<string, mixed>
     */
    private function buildClientWorkspacePayload(User $user, Client $client, DocumentAuthorizationService $docAuth): array
    {
        $client->load([
            'individualBorrower',
            'corporateClient.representatives',
            'assignedCro:id,name',
            'assignedDepartment:id,name',
            'duplicateOf:id,client_code,display_name',
            'loanApplications.workflowInstance.currentPhase',
        ]);

        $leads = Lead::query()
            ->with(['assignedCro:id,name', 'industry:id,name'])
            ->where('converted_client_id', $client->id)
            ->latest('id')
            ->get();

        $appIds = $client->loanApplications->pluck('id')->all();
        $leadIds = $leads->pluck('id')->all();

        $loanAccounts = $appIds
            ? LoanAccount::query()->whereIn('loan_application_id', $appIds)->latest('id')->get()
            : collect();

        $conversations = Conversation::query()
            ->with(['messages.sender:id,name', 'assignee:id,name'])
            ->where(function ($q) use ($client, $appIds, $leadIds) {
                $q->where('client_id', $client->id);
                if ($leadIds) {
                    $q->orWhereIn('lead_id', $leadIds);
                }
                if ($appIds) {
                    $q->orWhereIn('loan_application_id', $appIds);
                }
            })
            ->latest('last_message_at')
            ->get();

        $documents = $docAuth->scopeDocumentsQuery(Document::query(), $user)
            ->where(function ($q) use ($client, $appIds, $leadIds) {
                $q->where(fn ($c) => $c->whereIn('subject_type', [Client::class, 'client'])->where('subject_id', $client->id));
                if ($leadIds) {
                    $q->orWhere(fn ($l) => $l->whereIn('subject_type', [Lead::class, 'lead'])->whereIn('subject_id', $leadIds));
                }
                if ($appIds) {
                    $q->orWhere(fn ($a) => $a->whereIn('subject_type', [LoanApplication::class, 'loan_application'])->whereIn('subject_id', $appIds));
                }
            })
            ->with(['versions.uploader:id,name', 'documentType:id,code,name'])
            ->latest('updated_at')
            ->limit(25)
            ->get();

        $history = AuditLog::query()
            ->with('actor:id,name')
            ->whereIn('resource_type', [Client::class, 'client'])
            ->where('resource_id', $client->id)
            ->latest('created_at')
            ->limit(30)
            ->get();

        $canCommunicate = $user->can('crm.update') || $user->can('chatter.comment');

        return [
            'client' => $client,
            'leads' => $leads,
            'loanAccounts' => $loanAccounts,
            'conversations' => $conversations,
            'documents' => $documents,
            'history' => $history,
            'templates' => $canCommunicate ? CommunicationTemplate::query()->orderBy('name')->get(['id', 'name', 'channel', 'subject', 'body', 'status']) : [],
            'canCommunicate' => $canCommunicate,
            'canEdit' => $user->can('clients.update'),
        ];
    }
}
