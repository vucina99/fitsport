<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * "Moj nalog": any signed-in CMS user changes their own name and password.
 * A new password needs the current one. Email and role are changed only by
 * an administrator in the users module.
 */
class AccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->canAccessAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['name' => trim((string) $this->input('name'))]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'current_password' => ['nullable', 'string', 'required_with:password', 'current_password:web'],
            'password' => ['nullable', 'string', 'max:255', 'confirmed', Password::min(UserRequest::MIN_PASSWORD)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'ime i prezime',
            'current_password' => 'trenutna lozinka',
            'password' => 'nova lozinka',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.required_with' => 'Za promenu lozinke unesite trenutnu lozinku.',
            'current_password.current_password' => 'Trenutna lozinka nije ispravna.',
            'password.confirmed' => 'Nova lozinka i potvrda se ne poklapaju.',
        ];
    }
}
