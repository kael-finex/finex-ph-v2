<?php

namespace App\Http\Controllers\Workflow;

use App\Http\Controllers\Controller;
use App\Models\SavedFilter;
use App\Models\UserViewPreference;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SavedViewController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('saved-views.manage'), 403);

        return Inertia::render('workflows/saved-views/index', [
            'preferences' => UserViewPreference::query()->where('user_id', $request->user()->id)->get(),
            'savedFilters' => SavedFilter::query()
                ->where('user_id', $request->user()->id)
                ->orWhere('is_shared', true)
                ->get(),
        ]);
    }

    public function savePreference(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('saved-views.manage'), 403);

        $validated = $request->validate([
            'module_key' => ['required', 'string', 'max:60'],
            'default_view' => ['required', 'in:kanban,list,form,calendar,activity,timeline'],
            'group_by' => ['nullable', 'string', 'max:60'],
        ]);

        UserViewPreference::query()->updateOrCreate(
            ['user_id' => $request->user()->id, 'module_key' => $validated['module_key']],
            ['default_view' => $validated['default_view'], 'group_by' => $validated['group_by'] ?? null]
        );

        return back()->with('status', 'View preference saved.');
    }

    public function storeFilter(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('saved-views.manage'), 403);

        $validated = $request->validate([
            'module_key' => ['required', 'string', 'max:60'],
            'name' => ['required', 'string', 'max:100'],
            'filter_payload' => ['required', 'array'],
            'is_favorite' => ['boolean'],
        ]);

        SavedFilter::query()->create([
            'user_id' => $request->user()->id,
            'module_key' => $validated['module_key'],
            'name' => $validated['name'],
            'filter_payload' => $validated['filter_payload'],
            'is_favorite' => (bool) ($validated['is_favorite'] ?? false),
            'is_shared' => false,
        ]);

        return back()->with('status', 'Saved filter created.');
    }

    public function destroyFilter(Request $request, SavedFilter $savedFilter): RedirectResponse
    {
        abort_unless($savedFilter->user_id === $request->user()?->id, 403);
        $savedFilter->delete();

        return back()->with('status', 'Saved filter deleted.');
    }
}
