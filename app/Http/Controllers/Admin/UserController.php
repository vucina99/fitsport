<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\User;
use App\Services\Admin\UserAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * CMS accounts (administrators only). Passwords are never sent to the
 * browser; activation and deactivation live in UserStatusController.
 */
class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', User::class);

        $search = trim((string) $request->query('q', ''));
        $actor = $request->user();

        $users = User::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', '%'.mb_strtolower($search).'%')))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->currentRole()?->value,
                'role_label' => $user->currentRole()?->label() ?? 'Nepoznata uloga',
                'is_active' => (bool) $user->is_active,
                'last_login' => $this->local($user->last_login_at),
                'is_self' => $actor?->is($user) ?? false,
                'can' => [
                    'deactivate' => (bool) $user->is_active && Gate::allows('deactivate', $user),
                    'activate' => ! $user->is_active && Gate::allows('activate', $user),
                    'delete' => Gate::allows('delete', $user),
                ],
            ]);

        return Inertia::render('admin/users/Index', [
            'users' => $users,
            'filters' => ['q' => $search],
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', User::class);

        return Inertia::render('admin/users/Form', ['account' => null, ...$this->formOptions()]);
    }

    public function store(UserRequest $request, UserAccountService $accounts): RedirectResponse
    {
        /** @var array{name: string, email: string, role: string, is_active: bool, password: string} $data */
        $data = $request->accountData();
        $user = $accounts->create($data, $request->user());

        return redirect()->route('admin.users.edit', $user)->with('success', 'Nalog je kreiran. Lozinku korisniku prenesite lično, ne mejlom.');
    }

    public function edit(Request $request, User $user): Response
    {
        $this->authorize('update', $user);

        $roleDecision = Gate::inspect('changeRole', $user);
        $activeDecision = Gate::inspect('deactivate', $user);

        return Inertia::render('admin/users/Form', [
            'account' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->currentRole()?->value,
                'is_active' => (bool) $user->is_active,
                'last_login' => $this->local($user->last_login_at),
                'created' => $this->local($user->created_at),
                'is_self' => $request->user()?->is($user) ?? false,
                'role_locked' => $roleDecision->denied() ? $roleDecision->message() : null,
                'active_locked' => $user->is_active && $activeDecision->denied() ? $activeDecision->message() : null,
            ],
            ...$this->formOptions(),
        ]);
    }

    public function update(UserRequest $request, User $user, UserAccountService $accounts): RedirectResponse
    {
        $accounts->update($user, $request->accountData(), $request->user());

        return back()->with('success', 'Nalog je sačuvan.');
    }

    public function destroy(Request $request, User $user, UserAccountService $accounts): RedirectResponse
    {
        $this->authorize('delete', $user);

        $accounts->delete($user, $request->user());

        return redirect()->route('admin.users.index')->with('success', 'Nalog je obrisan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'roles' => UserRole::options(),
            'minPassword' => UserRequest::MIN_PASSWORD,
        ];
    }

    private function local(?Carbon $time): ?string
    {
        return $time?->copy()->setTimezone((string) config('fitsport.timezone'))->format('d.m.Y. H:i');
    }
}
