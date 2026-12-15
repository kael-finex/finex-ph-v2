<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Identity\AccountLifecycleService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class AccountActivationController extends Controller
{
    public function show(string $token): Response
    {
        return Inertia::render('auth/activate-account', [
            'token' => $token,
        ]);
    }

    public function store(Request $request, AccountLifecycleService $lifecycleService): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        try {
            $lifecycleService->activateWithToken($validated['token'], $validated['password']);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['token' => $e->getMessage()]);
        }

        return redirect()->route('login')->with('status', 'Account activated successfully. You may now sign in.');
    }
}
