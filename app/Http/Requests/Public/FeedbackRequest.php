<?php

namespace App\Http\Requests\Public;

use App\Content\Clubs;
use App\Enums\ComplaintType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Public complaint / suggestion / praise form. Name is optional, an email is
 * needed so the club can answer. "website" is a honeypot, handled silently by the controller.
 */
class FeedbackRequest extends FormRequest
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
            'type' => ['required', Rule::enum(ComplaintType::class)],
            'name' => ['nullable', 'string', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+()\/\s.-]{6,40}$/'],
            'location_id' => ['nullable', 'integer', Rule::in(app(Clubs::class)->ids())],
            'subject' => ['required', 'string', 'min:3', 'max:160'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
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
            'type' => mb_strtolower(__('ui.forms.type')),
            'name' => mb_strtolower(__('ui.forms.name')),
            'email' => mb_strtolower(__('ui.forms.email')),
            'phone' => mb_strtolower(__('ui.forms.phone')),
            'location_id' => mb_strtolower(__('ui.forms.location')),
            'subject' => mb_strtolower(__('ui.forms.subject')),
            'message' => mb_strtolower(__('ui.forms.message')),
            'consent' => mb_strtolower(__('ui.forms.consent_link')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return [
            ...$this->safe()->only(['type', 'name', 'email', 'phone', 'location_id', 'subject', 'message']),
            'consent' => true,
            'locale' => app()->getLocale(),
        ];
    }
}
