<?php

namespace App\Http\Controllers\Lending;

use App\Domain\Audit\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\RequirementCatalogItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ChecklistCatalogController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('loan-applications.view'), 403);

        $items = RequirementCatalogItem::query()
            ->orderBy('pack_group')
            ->orderBy('item_code')
            ->get();

        return Inertia::render('lending/checklists/index', [
            'items' => $items,
            'canReview' => $request->user()?->can('industries.manage') || $request->user()?->can('loan-applications.intake'),
        ]);
    }

    public function reviewItem(Request $request, RequirementCatalogItem $item, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()?->can('industries.manage') || $request->user()?->can('loan-applications.intake'), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'default_requirement_level' => ['required', 'in:required,if_applicable,conditional,not_applicable'],
            'cad_review_status' => ['required', 'in:pending_cad_review,agreed,changed,removed,added'],
            'cad_review_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $prev = $item->only(['title', 'default_requirement_level', 'cad_review_status']);
        $item->update($validated);
        $auditLogger->log('requirement_catalog.reviewed', RequirementCatalogItem::class, $item->id, $prev, $validated, $request->user());

        return back()->with('status', "Checklist item {$item->item_code} updated.");
    }
}
