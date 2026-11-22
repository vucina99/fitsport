<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AccountRequest;
use App\Http\Requests\Admin\UserRequest;
use App\Services\Admin\UserAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Moj nalog": every signed-in CMS user manages their own name and password.
 */
class AccountController extends Controller
{
    public function edit(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('admin/account/Edit', [
            'account' => [
                'name' => $user->name,
                'email' => $user->email,
                'role_label' => $user->currentRole()?->label() ?? 'Nepoznata uloga',
                'last_login' => $user->last_login_at?->copy()->setTimezone((string) config('fitsport.timezone'))->format('d.m.Y. H:i'),
            ],
            'minPassword' => UserRequest::MIN_PASSWORD,
        ]);
    }

    public function update(AccountRequest $request, UserAccountService $accounts): RedirectResponse
    {
        $password = $request->validated('password');

        $accounts->updateOwnAccount(
            $request->user(),
            (string) $request->validated('name'),
            filled($password) ? (string) $password : null,
            $request->session()->getId(),
        );

        if (filled($password)) {
            $request->session()->regenerate(true);
        }

        return back()->with('success', filled($password) ? 'Podaci i lozinka su sačuvani.' : 'Podaci su sačuvani.');
    }
}
