<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AppSettingController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewAny', AppSetting::class);

        $settings = AppSetting::query()
            ->orderBy('group')
            ->orderBy('key')
            ->get()
            ->map(fn (AppSetting $s) => [
                'id' => $s->id,
                'key' => $s->key,
                'group' => $s->group,
                'value' => $s->is_sensitive ? '********' : $s->value,
                'value_type' => $s->value_type,
                'is_sensitive' => $s->is_sensitive,
                'updated_at' => $s->updated_at?->toIso8601String(),
            ]);

        return Inertia::render('admin/settings/index', [
            'settings' => $settings,
        ]);
    }

    public function update(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        Gate::authorize('manage', AppSetting::class);

        $validated = $request->validate([
            'key' => ['required', 'string', 'max:100'],
            'group' => ['required', 'string', 'max:60'],
            'value' => ['nullable', 'string', 'max:2000'],
            'value_type' => ['required', 'in:string,boolean,integer,json'],
            'is_sensitive' => ['boolean'],
        ]);

        $existing = AppSetting::query()->where('key', $validated['key'])->first();
        $prev = $existing ? ['value' => $existing->is_sensitive ? '[REDACTED]' : $existing->value] : null;

        $setting = AppSetting::query()->updateOrCreate(
            ['key' => $validated['key']],
            [
                'group' => $validated['group'],
                'value' => $validated['value'],
                'value_type' => $validated['value_type'],
                'is_sensitive' => (bool) ($validated['is_sensitive'] ?? false),
                'updated_by' => $request->user()?->id,
            ]
        );

        $auditLogger->log(
            action: 'setting.updated',
            resourceType: AppSetting::class,
            resourceId: $setting->id,
            previousValues: $prev,
            newValues: ['key' => $setting->key, 'value' => $setting->is_sensitive ? '[REDACTED]' : $setting->value],
            actor: $request->user(),
        );

        return back()->with('status', "Setting [{$setting->key}] saved.");
    }
}
