<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Notifications\RoleNotificationFeedService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    public function index(Request $request, RoleNotificationFeedService $feedService): Response
    {
        $user = $request->user();
        $feed = $feedService->getFeed($user, 50);

        return Inertia::render('admin/notifications/index', [
            'notifications' => $user->notifications()->latest()->paginate(20)->withQueryString(),
            'feed' => $feed['items'],
            'unreadCount' => $feed['unread_count'],
        ]);
    }

    public function feed(Request $request, RoleNotificationFeedService $feedService): JsonResponse
    {
        return response()->json($feedService->getFeed($request->user(), 35));
    }

    public function markAsRead(Request $request, string $id, RoleNotificationFeedService $feedService): RedirectResponse|JsonResponse
    {
        $notification = $request->user()->notifications()->where('id', $id)->firstOrFail();
        $notification->markAsRead();
        $feedService->invalidateUserCache($request->user()->id);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back();
    }

    public function markItemRead(Request $request, RoleNotificationFeedService $feedService): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'item_key' => ['required', 'string', 'max:120'],
        ]);

        $feedService->markItemRead($request->user(), $validated['item_key']);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back();
    }

    public function markAllAsRead(Request $request, RoleNotificationFeedService $feedService): RedirectResponse|JsonResponse
    {
        $feedService->markAllSeen($request->user());

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'unread_count' => 0]);
        }

        return back()->with('status', 'All notifications marked as read.');
    }
}
