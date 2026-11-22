<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Admin\UserAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Activate or deactivate a CMS account. A deactivated user cannot sign in
 * and is signed out on the next request (EnsureUserIsAdmin).
 */
class UserStatusController extends Controller
{
    public function deactivate(Request $request, User $user, UserAccountService $accounts): RedirectResponse
    {
        $this->authorize('deactivate', $user);

        $accounts->setActive($user, false, $request->user());

        return back()->with('success', 'Nalog je deaktiviran. Korisnik se više ne može prijaviti.');
    }

    public function activate(Request $request, User $user, UserAccountService $accounts): RedirectResponse
    {
        $this->authorize('activate', $user);

        $accounts->setActive($user, true, $request->user());

        return back()->with('success', 'Nalog je ponovo aktivan.');
    }
}
