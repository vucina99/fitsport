<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LoginRequest;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Admin sign-in. There is no registration and no password reset form, so the
 * login never reveals whether an email exists. Accounts are created by artisan or seeder.
 */
class LoginController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('admin/Login');
    }

    public function store(LoginRequest $request, ActivityLogger $activity): RedirectResponse
    {
        $credentials = [
            'email' => mb_strtolower((string) $request->validated('email')),
            'password' => (string) $request->validated('password'),
            'is_active' => true,
        ];

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            Log::notice('Admin login failed.', ['ip_hash' => hash_hmac('sha256', (string) $request->ip(), (string) config('app.key'))]);

            throw ValidationException::withMessages([
                'email' => 'Mejl adresa ili lozinka nisu ispravni.',
            ]);
        }

        $request->session()->regenerate();

        $user = $request->user();
        if (! $user?->canAccessAdmin()) {
            Auth::guard('web')->logout();

            throw ValidationException::withMessages([
                'email' => 'Mejl adresa ili lozinka nisu ispravni.',
            ]);
        }

        $user->forceFill(['last_login_at' => now()])->save();
        $activity->log('auth.login', $user, 'Prijava na CMS');

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
