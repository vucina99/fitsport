<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

/**
 * Create or edit a CMS account (administrators only). The password is
 * required on create and optional on edit. Role and active flag changes on an
 * existing account also pass UserPolicy (no self-demotion, last admin stays).
 *
 * Password::uncompromised() is intentionally not used: it calls an external
 * service (Have I Been Pwned), which must not happen in tests or offline.
 */
class UserRequest extends FormRequest
{
    public const MIN_PASSWORD = 12;

    public function authorize(): bool
    {
        $user = $this->target();

        return $user instanceof User
            ? (bool) $this->user()?->can('update', $user)
            : (bool) $this->user()?->can('create', User::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => mb_strtolower(trim((string) $this->input('email'))),
            'name' => trim((string) $this->input('name')),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => [
                'required', 'string', 'email:rfc', 'max:190',
                Rule::unique(User::class, 'email')->ignore($this->target()?->getKey()),
            ],
            'role' => ['required', 'string', Rule::enum(UserRole::class)],
            'is_active' => ['boolean'],
            'password' => [
                $this->target() ? 'nullable' : 'required',
                'string', 'max:255', 'confirmed',
                Password::min(self::MIN_PASSWORD),
            ],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $target = $this->target();
            if (! $target instanceof User || $validator->errors()->isNotEmpty()) {
                return;
            }

            if ($this->input('role') !== $target->currentRole()?->value) {
                $decision = Gate::inspect('changeRole', $target);
                if ($decision->denied()) {
                    $validator->errors()->add('role', (string) $decision->message());
                }
            }

            if ($target->is_active && ! $this->boolean('is_active')) {
                $decision = Gate::inspect('deactivate', $target);
                if ($decision->denied()) {
                    $validator->errors()->add('is_active', (string) $decision->message());
                }
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'ime i prezime',
            'email' => 'mejl adresa',
            'role' => 'uloga',
            'is_active' => 'aktivan nalog',
            'password' => 'lozinka',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'Nalog sa ovom mejl adresom već postoji.',
            'role.enum' => 'Izaberite jednu od ponuđenih uloga.',
            'password.confirmed' => 'Lozinka i potvrda lozinke se ne poklapaju.',
        ];
    }

    /**
     * @return array{name: string, email: string, role: string, is_active: bool, password: string|null}
     */
    public function accountData(): array
    {
        return [
            'name' => (string) $this->validated('name'),
            'email' => (string) $this->validated('email'),
            'role' => (string) $this->validated('role'),
            'is_active' => (bool) $this->validated('is_active'),
            'password' => filled($this->validated('password')) ? (string) $this->validated('password') : null,
        ];
    }

    private function target(): ?User
    {
        $user = $this->route('user');

        return $user instanceof User ? $user : null;
    }
}
