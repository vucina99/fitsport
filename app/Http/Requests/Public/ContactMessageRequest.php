<?php

namespace App\Http\Requests\Public;

use App\Content\Clubs;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Public contact form. The "website" field is a honeypot that real visitors never see.
 */
class ContactMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+()\/\s.-]{6,40}$/'],
            'subject' => ['nullable', 'string', 'max:160'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            'location_id' => ['nullable', 'integer', Rule::in(app(Clubs::class)->ids())],
            'consent' => ['accepted'],
            'website' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => mb_strtolower(__('ui.forms.name')),
            'email' => mb_strtolower(__('ui.forms.email')),
            'phone' => mb_strtolower(__('ui.forms.phone')),
            'subject' => mb_strtolower(__('ui.forms.subject')),
            'message' => mb_strtolower(__('ui.forms.message')),
            'location_id' => mb_strtolower(__('ui.forms.location')),
            'consent' => mb_strtolower(__('ui.forms.consent_link')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return [
            ...$this->safe()->only(['name', 'email', 'phone', 'subject', 'message', 'location_id']),
            'consent' => true,
            'locale' => app()->getLocale(),
        ];
    }
}
