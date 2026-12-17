<?php

namespace App\Http\Controllers\Directory;

use App\Domain\Audit\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\EmployeeProfile;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeDirectoryController extends Controller
{
    public function show(Request $request, User $user): JsonResponse
    {
        $this->authorizeDirectoryRead($request, $user);

        $user->load([
            'roles:id,name,is_active,archived_at',
            'employeeProfile:id,user_id,employee_code,display_title,work_phone,avatar_path,avatar_updated_at',
            'primaryDepartmentMembership.department:id,name,code',
            'primaryDepartmentMembership.position:id,title',
        ]);

        $profile = $user->employeeProfile;
        $membership = $user->primaryDepartmentMembership;

        return response()->json([
            'employee' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $request->user()?->id === $user->id || $request->user()?->can('users.view') ? $user->email : null,
                'avatar' => $profile?->avatar_path ? route('directory.employees.avatar', $user) : null,
                'employee_code' => $profile?->employee_code,
                'display_title' => $profile?->display_title,
                'department' => $membership?->department?->name,
                'position' => $membership?->position?->title,
                'roles' => $user->activeRoles()->pluck('name')->values()->all(),
                'avatar_updated_at' => $profile?->avatar_updated_at?->toIso8601String(),
            ],
        ]);
    }

    public function avatar(Request $request, User $user): StreamedResponse
    {
        $this->authorizeDirectoryRead($request, $user);

        $path = EmployeeProfile::query()->where('user_id', $user->id)->value('avatar_path');
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, max-age=3600',
            'Content-Disposition' => 'inline',
        ]);
    }

    public function updateAvatar(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
        ]);

        $profile = EmployeeProfile::query()->firstOrCreate(['user_id' => $user->id]);
        $oldPath = $profile->avatar_path;
        $file = $validated['avatar'];
        $path = $file->storeAs(
            'employee-avatars/'.$user->id,
            Str::uuid()->toString().'.'.$file->extension(),
            'local',
        );

        $profile->forceFill([
            'avatar_path' => $path,
            'avatar_mime' => $file->getMimeType(),
            'avatar_updated_at' => now(),
        ])->save();

        if ($oldPath && Storage::disk('local')->exists($oldPath)) {
            Storage::disk('local')->delete($oldPath);
        }

        $auditLogger->log('employee.avatar_updated', EmployeeProfile::class, $profile->id, null, [
            'user_id' => $user->id,
            'mime' => $profile->avatar_mime,
        ], $user, request: $request);

        return back()->with('status', 'Profile photo updated.');
    }

    public function removeAvatar(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $user = $request->user();
        $profile = EmployeeProfile::query()->where('user_id', $user->id)->first();

        if ($profile?->avatar_path && Storage::disk('local')->exists($profile->avatar_path)) {
            Storage::disk('local')->delete($profile->avatar_path);
        }

        $profile?->forceFill([
            'avatar_path' => null,
            'avatar_mime' => null,
            'avatar_updated_at' => null,
        ])->save();

        $auditLogger->log('employee.avatar_removed', EmployeeProfile::class, $profile?->id, null, [
            'user_id' => $user->id,
        ], $user, request: $request);

        return back()->with('status', 'Profile photo removed.');
    }

    private function authorizeDirectoryRead(Request $request, User $user): void
    {
        $viewer = $request->user();

        abort_unless(
            $viewer?->id === $user->id
                || $viewer?->can('users.view')
                || $viewer?->can('chatter.view')
                || $viewer?->can('crm.view')
                || $viewer?->can('loan-applications.view')
                || $viewer?->can('tasks.view')
                || $viewer?->can('activities.view'),
            403,
        );
    }
}
