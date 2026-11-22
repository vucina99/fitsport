<?php

namespace App\Http\Requests\Admin;

use App\Enums\MediaCollection;
use App\Models\Location;
use App\Models\Media;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Metadata of a media item. Gallery images are shown publicly as content, so
 * they need alt text in both languages.
 */
class MediaUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $media = $this->route('media');

        return $media instanceof Media && (bool) $this->user()?->can('update', $media);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'alt' => ['nullable', 'array'],
            'alt.sr' => ['nullable', 'string', 'max:250', 'required_if:collection,'.MediaCollection::Gallery->value],
            'alt.en' => ['nullable', 'string', 'max:250', 'required_if:collection,'.MediaCollection::Gallery->value],
            'caption' => ['nullable', 'array'],
            'caption.sr' => ['nullable', 'string', 'max:300'],
            'caption.en' => ['nullable', 'string', 'max:300'],
            'credit' => ['nullable', 'string', 'max:255'],
            'license' => ['nullable', 'string', 'max:255'],
            'source_url' => ['nullable', 'string', 'max:2048', 'url:http,https'],
            'collection' => ['required', Rule::enum(MediaCollection::class)],
            'location_id' => ['nullable', 'integer', Rule::exists(Location::class, 'id')],
            'is_demo' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'alt.sr.required_if' => 'Slike u galeriji moraju imati alternativni tekst (SR).',
            'alt.en.required_if' => 'Slike u galeriji moraju imati alternativni tekst (EN).',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'alt.sr' => 'alternativni tekst (SR)',
            'alt.en' => 'alternativni tekst (EN)',
            'caption.sr' => 'opis (SR)',
            'caption.en' => 'opis (EN)',
            'credit' => 'autor',
            'license' => 'licenca',
            'source_url' => 'izvor',
            'collection' => 'kolekcija',
            'location_id' => 'lokacija',
            'sort_order' => 'redosled',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function attributesForModel(): array
    {
        return [
            'alt' => TranslatedInput::normalize($this->validated('alt')),
            'caption' => TranslatedInput::normalize($this->validated('caption')),
            'credit' => $this->validated('credit') ?: null,
            'license' => $this->validated('license') ?: null,
            'source_url' => $this->validated('source_url') ?: null,
            'collection' => $this->validated('collection'),
            'location_id' => $this->validated('location_id'),
            'is_demo' => $this->boolean('is_demo'),
            'sort_order' => (int) ($this->validated('sort_order') ?? 0),
        ];
    }
}
