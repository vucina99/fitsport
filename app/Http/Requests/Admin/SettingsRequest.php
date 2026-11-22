<?php

namespace App\Http\Requests\Admin;

use App\Models\Setting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Editable site settings. Form fields use underscores (site_name) because
 * Laravel validation treats dots as nesting; FIELDS maps them to setting keys.
 */
class SettingsRequest extends FormRequest
{
    /** @var array<string, string> form field => settings key */
    public const FIELDS = [
        'site_name' => 'site.name',
        'contact_phone' => 'contact.phone',
        'contact_email' => 'contact.email',
        'social_instagram' => 'social.instagram',
        'social_facebook' => 'social.facebook',
        'social_tiktok' => 'social.tiktok',
        'analytics_id' => 'analytics.id',
        'meta_pixel_id' => 'meta.pixel_id',
    ];

    public function authorize(): bool
    {
        return (bool) $this->user()?->can('create', Setting::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'values' => ['required', 'array'],
            'values.site_name' => ['required', 'string', 'max:100'],
            'values.contact_phone' => ['nullable', 'string', 'max:50', 'regex:/^[0-9+()\/\s.-]{6,50}$/'],
            'values.contact_email' => ['nullable', 'email:rfc', 'max:255'],
            'values.social_instagram' => ['nullable', 'url:https', 'max:255', 'regex:#^https://(www\.)?instagram\.com/#i'],
            'values.social_facebook' => ['nullable', 'url:https', 'max:255', 'regex:#^https://(www\.|m\.)?facebook\.com/#i'],
            'values.social_tiktok' => ['nullable', 'url:https', 'max:255', 'regex:#^https://(www\.)?tiktok\.com/@[A-Za-z0-9._]+/?$#i'],
            'values.analytics_id' => ['nullable', 'string', 'max:30', 'regex:/^(G|GT|AW)-[A-Z0-9]{4,20}$/'],
            'values.meta_pixel_id' => ['nullable', 'string', 'regex:/^\d{10,20}$/'],
            'verified' => ['nullable', 'array'],
        ];

        foreach (array_keys(self::FIELDS) as $field) {
            $rules["verified.{$field}"] = ['boolean'];
        }

        return $rules;
    }

    /**
     * A value can only be confirmed when it exists.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                foreach (array_keys(self::FIELDS) as $field) {
                    if ($this->boolean("verified.{$field}") && blank($this->input("values.{$field}"))) {
                        $validator->errors()->add("verified.{$field}", 'Prazna vrednost ne može biti označena kao potvrđena.');
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'values.site_name' => 'naziv sajta',
            'values.contact_phone' => 'telefon',
            'values.contact_email' => 'e-adresa',
            'values.social_instagram' => 'Instagram',
            'values.social_facebook' => 'Facebook',
            'values.social_tiktok' => 'TikTok',
            'values.analytics_id' => 'Analytics ID',
            'values.meta_pixel_id' => 'Meta Pixel ID',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'values.contact_phone.regex' => 'Telefon sme da sadrži samo cifre, razmake i znakove + ( ) / . -',
            'values.social_instagram.regex' => 'Unesite adresu profila na instagram.com.',
            'values.social_facebook.regex' => 'Unesite adresu stranice na facebook.com.',
            'values.social_tiktok.regex' => 'Unesite adresu profila u obliku https://www.tiktok.com/@nalog.',
            'values.analytics_id.regex' => 'Unesite Google Analytics ID u obliku G-XXXXXXX.',
            'values.meta_pixel_id.regex' => 'Meta Pixel ID sadrži samo cifre, od 10 do 20 cifara.',
        ];
    }

    /**
     * @return array<string, array{value: ?string, verified: bool}> keyed by settings key
     */
    public function settings(): array
    {
        $values = (array) $this->validated('values');
        $settings = [];

        foreach (self::FIELDS as $field => $key) {
            $value = isset($values[$field]) ? trim((string) $values[$field]) : '';
            $settings[$key] = [
                'value' => $value === '' ? null : $value,
                'verified' => $value !== '' && $this->boolean("verified.{$field}"),
            ];
        }

        return $settings;
    }
}
