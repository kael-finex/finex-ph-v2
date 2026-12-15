<?php

use App\Http\Controllers\Settings\IndustryRequirementsAdminController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
});

Route::middleware(['auth'])->group(function () {
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::inertia('settings/appearance', 'settings/appearance')->name('appearance.edit');

    Route::get('settings/lending/industries', [IndustryRequirementsAdminController::class, 'index'])->name('settings.lending.industries');
    Route::post('settings/lending/industries', [IndustryRequirementsAdminController::class, 'storeIndustry'])->name('settings.lending.industries.store');
    Route::patch('settings/lending/industries/{industry}/toggle', [IndustryRequirementsAdminController::class, 'toggleIndustry'])->name('settings.lending.industries.toggle');
    Route::post('settings/lending/industries/{industry}/versions', [IndustryRequirementsAdminController::class, 'createTemplateVersion'])->name('settings.lending.industries.versions.store');
    Route::patch('settings/lending/templates/{template}/status', [IndustryRequirementsAdminController::class, 'updateTemplateStatus'])->name('settings.lending.templates.status');
    Route::post('settings/lending/templates/{template}/requirements', [IndustryRequirementsAdminController::class, 'addRequirement'])->name('settings.lending.templates.requirements.store');
    Route::patch('settings/lending/mappings/{mapping}', [IndustryRequirementsAdminController::class, 'updateMapping'])->name('settings.lending.mappings.update');
});

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');
