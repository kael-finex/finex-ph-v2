<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AppSettingController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\DepartmentContextController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\PositionController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SecurityEventController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Auth\AccountActivationController;
use App\Http\Controllers\Auth\ForcePasswordChangeController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['guest'])->group(function () {
    Route::get('activate-account/{token}', [AccountActivationController::class, 'show'])->name('account.activate');
    Route::post('activate-account', [AccountActivationController::class, 'store'])->name('account.activate.store');
});

Route::middleware(['auth', 'active.account'])->group(function () {
    Route::get('force-password-change', [ForcePasswordChangeController::class, 'edit'])->name('password.force-change');
    Route::put('force-password-change', [ForcePasswordChangeController::class, 'update'])->name('password.force-change.update');
});

Route::middleware(['auth', 'active.account', 'password.changed', 'mfa.enrolled'])->group(function () {
    Route::get('dashboard', AdminDashboardController::class)->name('dashboard');
    Route::post('context/department', DepartmentContextController::class)->name('context.department');

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('users', [UserManagementController::class, 'index'])->name('users.index');
        Route::get('users/create', [UserManagementController::class, 'create'])->name('users.create');
        Route::post('users', [UserManagementController::class, 'store'])->name('users.store');
        Route::get('users/{user}', [UserManagementController::class, 'show'])->name('users.show');
        Route::get('users/{user}/edit', [UserManagementController::class, 'edit'])->name('users.edit');
        Route::put('users/{user}', [UserManagementController::class, 'update'])->name('users.update');
        Route::patch('users/{user}/status', [UserManagementController::class, 'updateStatus'])
            ->middleware('password.confirm')
            ->name('users.status');
        Route::put('users/{user}/roles', [UserManagementController::class, 'assignRoles'])
            ->middleware('password.confirm')
            ->name('users.roles');
        Route::post('users/{user}/revoke-sessions', [UserManagementController::class, 'revokeSessions'])
            ->middleware('password.confirm')
            ->name('users.revoke-sessions');

        Route::get('departments', [DepartmentController::class, 'index'])->name('departments.index');
        Route::post('departments', [DepartmentController::class, 'store'])->name('departments.store');
        Route::put('departments/{department}', [DepartmentController::class, 'update'])->name('departments.update');

        Route::get('positions', [PositionController::class, 'index'])->name('positions.index');
        Route::post('positions', [PositionController::class, 'store'])->name('positions.store');
        Route::put('positions/{position}', [PositionController::class, 'update'])->name('positions.update');

        Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
        Route::post('roles', [RoleController::class, 'store'])->name('roles.store');
        Route::put('roles/{role}', [RoleController::class, 'update'])->name('roles.update');

        Route::get('permissions', [PermissionController::class, 'index'])->name('permissions.index');

        Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

        Route::get('security-events', [SecurityEventController::class, 'index'])->name('security-events.index');
        Route::post('security-events/{securityEvent}/review', [SecurityEventController::class, 'review'])->name('security-events.review');

        Route::get('settings', [AppSettingController::class, 'index'])->name('settings.index');
        Route::put('settings', [AppSettingController::class, 'update'])
            ->middleware('password.confirm')
            ->name('settings.update');
    });
});

require __DIR__.'/settings.php';
