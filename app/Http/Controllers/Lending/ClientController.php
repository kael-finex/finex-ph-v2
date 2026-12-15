<?php

namespace App\Http\Controllers\Lending;

use App\Domain\Clients\ClientService;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Industry;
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

        $clients = Client::query()
            ->with(['individualBorrower', 'corporateClient', 'assignedCro:id,name', 'duplicateOf:id,client_code,display_name'])
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('client_code', 'like', "%{$search}%")
                    ->orWhere('display_name', 'like', "%{$search}%");
            }))
            ->when($type !== '', fn ($q) => $q->where('client_type', $type))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('lending/clients/index', [
            'clients' => $clients,
            'industries' => Industry::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']),
            'filters' => ['search' => $search, 'type' => $type],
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

    public function show(Client $client): Response
    {
        $this->authorize('view', $client);

        $client->load([
            'individualBorrower',
            'corporateClient.representatives',
            'assignedCro:id,name',
            'assignedDepartment:id,name',
            'duplicateOf:id,client_code,display_name',
            'loanApplications.workflowInstance.currentPhase',
        ]);

        return Inertia::render('lending/clients/show', [
            'client' => $client,
        ]);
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
}
