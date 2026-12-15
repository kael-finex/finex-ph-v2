<?php

namespace App\Http\Controllers\Collections;

use App\Domain\Collections\CollectionService;
use App\Http\Controllers\Controller;
use App\Models\ArProjection;
use App\Models\Cheque;
use App\Models\CollectionCase;
use App\Models\ExtensionRequest;
use App\Models\LoanAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CollectionController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('collections.view') || $request->user()?->can('cheques.view'), 403);

        return Inertia::render('collections/index', [
            'cheques' => Cheque::query()->with('loanAccount.primaryClient:id,display_name')->latest('id')->limit(30)->get(),
            'projections' => ArProjection::query()->withCount('items')->latest('id')->limit(12)->get(),
            'extensions' => ExtensionRequest::query()->with('cheque:id,cheque_number', 'loanAccount:id,account_no')->latest('id')->limit(20)->get(),
            'cases' => CollectionCase::query()->with('loanAccount.primaryClient:id,display_name', 'bouncedCheque:id,cheque_number')->latest('id')->limit(20)->get(),
            'accounts' => LoanAccount::query()->with('primaryClient:id,display_name')->where('operational_status', 'active')->get(['id', 'account_no', 'primary_client_id']),
        ]);
    }

    public function storeCheque(Request $request, LoanAccount $loanAccount, CollectionService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('cheques.manage'), 403);

        $validated = $request->validate([
            'cheque_number' => ['required', 'string', 'max:60'],
            'bank_name' => ['required', 'string', 'max:120'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'original_due_date' => ['required', 'date'],
            'is_security_cheque' => ['nullable', 'boolean'],
        ]);

        $service->registerCheque($loanAccount, $validated, $request->user());

        return back()->with('status', 'Cheque registered.');
    }

    public function storeProjection(Request $request, CollectionService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('collections.manage') || $request->user()?->can('cheques.manage'), 403);

        $validated = $request->validate([
            'cycle_day' => ['required', 'integer', 'in:2,10,17,25'],
            'cycle_month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
        ]);

        $service->createArProjection((int) $validated['cycle_day'], $validated['cycle_month'], $request->user());

        return back()->with('status', 'AR Projection generated.');
    }

    public function countersignProjection(Request $request, ArProjection $arProjection, CollectionService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('cheques.countersign'), 403);
        $service->countersignDepositRequest($arProjection, $request->user());

        return back()->with('status', 'Deposit request countersigned.');
    }

    public function storeExtension(Request $request, LoanAccount $loanAccount, Cheque $cheque, CollectionService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('extensions.screen'), 403);

        $validated = $request->validate(['requested_new_date' => ['required', 'date']]);
        $service->submitExtensionRequest($loanAccount, $cheque, $validated['requested_new_date'], $request->user());

        return back()->with('status', 'Extension request logged.');
    }

    public function decideExtension(Request $request, ExtensionRequest $extensionRequest, CollectionService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('extensions.decide'), 403);

        $validated = $request->validate([
            'decision' => ['required', 'in:approved,declined'],
            'fee_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $service->decideExtensionRequest($extensionRequest, $validated['decision'], $validated['fee_amount'] ?? null, $request->user());

        return back()->with('status', 'Extension decision recorded.');
    }

    public function bounceCheque(Request $request, Cheque $cheque, CollectionService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('collections.manage'), 403);
        $service->recordBouncedCheque($cheque, $request->user(), $request->input('notes'));

        return back()->with('status', 'Bounced cheque & collection case recorded.');
    }
}
