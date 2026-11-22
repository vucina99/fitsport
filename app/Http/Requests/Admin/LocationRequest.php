<?php

namespace App\Http\Requests\Admin;

use App\Enums\ContentStatus;
use App\Models\Location;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Location identity, SR/EN copy, contact data and SEO. Verification and
 * opening hours have their own requests (separate, explicit actions).
 */
class LocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $location = $this->route('location');

        return $location instanceof Location
            ? (bool) $this->user()?->can('update', $location)
            : (bool) $this->user()?->can('create', Location::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => is_string($this->input('slug')) ? strtolower(trim($this->input('slug'))) : $this->input('slug'),
            'latitude' => $this->blankToNull('latitude'),
            'longitude' => $this->blankToNull('longitude'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $location = $this->route('location');

        return [
            'slug' => [
                'required', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('locations', 'slug')->ignore($location instanceof Location ? $location->id : null),
            ],
            'accent' => ['required', Rule::in(Location::ACCENTS)],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],

            'name' => ['required', 'array'],
            'name.sr' => ['required', 'string', 'max:120'],
            'name.en' => ['nullable', 'string', 'max:120', 'required_if:english_confirmed,true'],
            'tagline' => ['nullable', 'array'],
            'tagline.sr' => ['nullable', 'string', 'max:200'],
            'tagline.en' => ['nullable', 'string', 'max:200'],
            'intro' => ['nullable', 'array'],
            'intro.sr' => ['nullable', 'string', 'max:1500'],
            'intro.en' => ['nullable', 'string', 'max:1500'],
            'story' => ['nullable', 'array'],
            'story.sr' => ['nullable', 'string', 'max:30000'],
            'story.en' => ['nullable', 'string', 'max:30000'],

            'highlights' => ['nullable', 'array'],
            'highlights.sr' => ['nullable', 'array', 'max:8'],
            'highlights.sr.*.title' => ['required', 'string', 'max:120'],
            'highlights.sr.*.text' => ['nullable', 'string', 'max:500'],
            'highlights.en' => ['nullable', 'array', 'max:8'],
            'highlights.en.*.title' => ['required', 'string', 'max:120'],
            'highlights.en.*.text' => ['nullable', 'string', 'max:500'],

            'amenities' => ['nullable', 'array'],
            'amenities.sr' => ['nullable', 'array', 'max:20'],
            'amenities.sr.*' => ['required', 'string', 'max:120'],
            'amenities.en' => ['nullable', 'array', 'max:20'],
            'amenities.en.*' => ['required', 'string', 'max:120'],

            'address_line' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'phone' => ['nullable', 'string', 'max:50', 'regex:/^[0-9+()\/\s.-]{6,50}$/'],
            'email' => ['nullable', 'email:rfc', 'max:255'],
            'map_url' => ['nullable', 'url:https', 'max:2048'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],

            'seo_title' => ['nullable', 'array'],
            'seo_title.sr' => ['nullable', 'string', 'max:70'],
            'seo_title.en' => ['nullable', 'string', 'max:70'],
            'seo_description' => ['nullable', 'array'],
            'seo_description.sr' => ['nullable', 'string', 'max:170'],
            'seo_description.en' => ['nullable', 'string', 'max:170'],

            'is_demo' => ['boolean'],
            'is_indexable' => ['boolean'],
            'status' => ['required', Rule::enum(ContentStatus::class)],
            'english_confirmed' => ['boolean'],
        ];
    }

    /**
     * Indexing and demo rules depend on the stored verification state, which
     * this form never changes (see LocationVerificationController).
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $location = $this->route('location');
                $verified = $location instanceof Location && $location->is_verified;
                $demo = $this->boolean('is_demo');

                if ($this->boolean('is_indexable') && (! $verified || $demo)) {
                    $validator->errors()->add('is_indexable', 'Indeksiranje je dozvoljeno samo za verifikovanu lokaciju koja nije demo.');
                }

                if ($demo && $verified) {
                    $validator->errors()->add('is_demo', 'Verifikovana lokacija ne može biti demo. Prvo poništite verifikaciju.');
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
            'slug' => 'adresa stranice (slug)',
            'accent' => 'akcenat',
            'name.sr' => 'naziv (SR)',
            'name.en' => 'naziv (EN)',
            'highlights.sr.*.title' => 'naslov istaknute stavke (SR)',
            'highlights.en.*.title' => 'naslov istaknute stavke (EN)',
            'amenities.sr.*' => 'pogodnost (SR)',
            'amenities.en.*' => 'pogodnost (EN)',
            'address_line' => 'adresa',
            'city' => 'grad',
            'postal_code' => 'poštanski broj',
            'phone' => 'telefon',
            'email' => 'e-adresa',
            'map_url' => 'link mape',
            'latitude' => 'geografska širina',
            'longitude' => 'geografska dužina',
            'seo_title.sr' => 'SEO naslov (SR)',
            'seo_title.en' => 'SEO naslov (EN)',
            'seo_description.sr' => 'SEO opis (SR)',
            'seo_description.en' => 'SEO opis (EN)',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.regex' => 'Slug sme da sadrži samo mala slova bez dijakritika, brojeve i crtice.',
            'phone.regex' => 'Telefon sme da sadrži samo cifre, razmake i znakove + ( ) / . -',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function attributesForModel(): array
    {
        $attributes = [
            'slug' => $this->validated('slug'),
            'accent' => $this->validated('accent'),
            'sort_order' => (int) ($this->validated('sort_order') ?? 0),
            'address_line' => $this->validated('address_line'),
            'city' => $this->validated('city'),
            'postal_code' => $this->validated('postal_code'),
            'phone' => $this->validated('phone'),
            'email' => $this->validated('email'),
            'map_url' => $this->validated('map_url'),
            'latitude' => $this->validated('latitude'),
            'longitude' => $this->validated('longitude'),
            'is_demo' => $this->boolean('is_demo'),
            'is_indexable' => $this->boolean('is_indexable'),
        ];

        foreach (['name', 'tagline', 'intro', 'story', 'seo_title', 'seo_description'] as $field) {
            $attributes[$field] = $this->texts($field);
        }

        $attributes['highlights'] = $this->lists('highlights', fn (array $item) => [
            'title' => trim((string) $item['title']),
            'text' => trim((string) ($item['text'] ?? '')),
        ]);
        $attributes['amenities'] = $this->lists('amenities', fn ($item) => trim((string) $item));

        return $attributes;
    }

    /**
     * Scalar translations; both locales are always sent so a cleared field really clears.
     *
     * @return array{sr: string|null, en: string|null}
     */
    private function texts(string $field): array
    {
        $values = $this->validated($field);

        return TranslatedInput::normalize(is_array($values) ? $values : null);
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function lists(string $field, callable $map): array
    {
        $values = (array) ($this->validated($field) ?? []);

        return [
            'sr' => array_values(array_map($map, (array) ($values['sr'] ?? []))),
            'en' => array_values(array_map($map, (array) ($values['en'] ?? []))),
        ];
    }

    private function blankToNull(string $key): mixed
    {
        $value = $this->input($key);

        return is_string($value) && trim($value) === '' ? null : $value;
    }
}
