<?php

namespace App\Http\Requests\Admin;

use App\Enums\ContentStatus;
use App\Enums\MediaCollection;
use App\Models\Media;
use App\Models\Partner;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PartnerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $partner = $this->route('partner');

        return $partner instanceof Partner
            ? (bool) $this->user()?->can('update', $partner)
            : (bool) $this->user()?->can('create', Partner::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'url' => ['nullable', 'string', 'max:2048', 'url:https'],
            'description' => ['nullable', 'array'],
            'description.sr' => ['nullable', 'string', 'max:1000'],
            'description.en' => ['nullable', 'string', 'max:1000'],
            'benefit' => ['nullable', 'array'],
            'benefit.sr' => ['nullable', 'string', 'max:300'],
            'benefit.en' => ['nullable', 'string', 'max:300'],
            'logo_media_id' => ['nullable', 'integer', Rule::exists(Media::class, 'id')],
            'is_demo' => ['boolean'],
            'admin_note' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'status' => ['required', Rule::enum(ContentStatus::class)],
            'english_confirmed' => ['boolean'],
            'permission_confirmed' => ['boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $errors = $validator->errors();

                foreach (['description', 'benefit'] as $field) {
                    if ($this->boolean('english_confirmed') && filled($this->input("{$field}.sr")) && blank($this->input("{$field}.en"))) {
                        $errors->add("{$field}.en", 'Unesite engleski tekst pre potvrde prevoda.');
                    }
                }

                // Publishing a partner that is not live yet needs an explicit confirmation
                // that the partner allowed the use of its name and logo.
                $partner = $this->route('partner');
                $alreadyPublished = $partner instanceof Partner && $partner->isPublished();
                if ($this->input('status') === ContentStatus::Published->value && ! $alreadyPublished && ! $this->boolean('permission_confirmed')) {
                    $errors->add('permission_confirmed', 'Pre objave potvrdite da partner dozvoljava korišćenje naziva i logotipa.');
                }

                $logo = $this->input('logo_media_id');
                if ($logo !== null && ! $errors->has('logo_media_id')) {
                    $collection = Media::query()->whereKey($logo)->first()?->collection;
                    if ($collection !== null && ! in_array($collection, [MediaCollection::Partner, MediaCollection::General], true)) {
                        $errors->add('logo_media_id', 'Logo mora biti iz kolekcije Partner ili Opšte.');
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
            'name' => 'naziv',
            'url' => 'veb adresa',
            'description.sr' => 'opis (SR)',
            'description.en' => 'opis (EN)',
            'benefit.sr' => 'pogodnost (SR)',
            'benefit.en' => 'pogodnost (EN)',
            'logo_media_id' => 'logo',
            'admin_note' => 'interna napomena',
            'sort_order' => 'redosled',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'url.url' => 'Veb adresa mora biti ispravna i počinjati sa https://.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function attributesForModel(): array
    {
        return [
            'name' => trim((string) $this->validated('name')),
            'url' => $this->validated('url') ?: null,
            'description' => TranslatedInput::normalize($this->validated('description')),
            'benefit' => TranslatedInput::normalize($this->validated('benefit')),
            'logo_media_id' => $this->validated('logo_media_id'),
            'is_demo' => $this->boolean('is_demo'),
            'admin_note' => $this->validated('admin_note') ?: null,
            'sort_order' => (int) ($this->validated('sort_order') ?? 0),
        ];
    }
}
