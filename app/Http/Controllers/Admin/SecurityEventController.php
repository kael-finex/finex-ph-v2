<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\SecurityEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SecurityEventController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', SecurityEvent::class);

        $severity = trim((string) $request->string('severity'));

        $events = SecurityEvent::query()
            ->with(['user:id,name,email', 'reviewer:id,name'])
            ->when($severity !== '', fn ($q) => $q->where('severity', $severity))
            ->latest('created_at')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('admin/security-events/index', [
            'events' => $events,
            'filters' => ['severity' => $severity],
        ]);
    }

    public function review(Request $request, SecurityEvent $securityEvent, AuditLogger $auditLogger): RedirectResponse
    {
        Gate::authorize('review', $securityEvent);

        $securityEvent->forceFill([
            'reviewed_at' => now(),
            'reviewed_by' => $request->user()?->id,
        ])->save();

        $auditLogger->log('security_event.reviewed', SecurityEvent::class, $securityEvent->id, null, null, $request->user());

        return back()->with('status', 'Security event marked as reviewed.');
    }
}
