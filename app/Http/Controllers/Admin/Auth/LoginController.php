<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Push\PushDevice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(): View|RedirectResponse
    {
        if (auth()->check()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ]);

        $authenticated = Auth::attemptWhen([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
            'status' => 'active',
        ], fn (User $user) => $user->hasPortalAccess(), (bool) ($credentials['remember'] ?? false));

        if ($authenticated) {
            $request->session()->regenerate();
            $request->user()->update(['last_login_at' => now()]);

            return redirect()->intended(route('admin.dashboard'));
        }

        return back()
            ->withErrors(['email' => 'Invalid credentials or inactive account.'])
            ->onlyInput('email');
    }

    public function logout(Request $request, PushDevice $device): RedirectResponse
    {
        // Notifications carry client names, so they stop on this device.
        $device->forgetQuietly($request->user(), $request->input('push_endpoint'));

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
