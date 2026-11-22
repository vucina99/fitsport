<?php

namespace App\Http\Requests\Admin;

use App\Enums\ContentStatus;
use App\Enums\MediaCollection;
use App\Models\Trainer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TrainerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $trainer = $this->route('trainer');

        return $trainer instanceof Trainer
            ? (bool) $this->user()?->can('update', $trainer)
            : (bool) $this->user()?->can('create', Trainer::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $trainer = $this->route('trainer');

        return [
            'name' => ['required', 'string', 'max:150'],
            'slug' => [
                'required', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('trainers', 'slug')->ignore($trainer instanceof Trainer ? $trainer->id : null),
            ],
            'role' => ['nullable', 'array'],
            'role.sr' => ['nullable', 'string', 'max:150'],
            'role.en' => ['nullable', 'string', 'max:150'],
            'bio' => ['nullable', 'array'],
            'bio.sr' => ['nullable', 'string', 'max:20000'],
            'bio.en' => ['nullable', 'string', 'max:20000'],
            'photo_media_id' => [
                'nullable', 'integer',
                Rule::exists('media', 'id')->where('collection', MediaCollection::Trainer->value),
            ],
            'is_demo' => ['boolean'],
            'admin_note' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'status' => ['required', Rule::enum(ContentStatus::class)],
            'english_confirmed' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.regex' => 'Slug sme da sadrži samo mala slova bez dijakritika, brojeve i crtice.',
            'photo_media_id.exists' => 'Izaberite fotografiju iz kolekcije "Trener".',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'ime',
            'role.sr' => 'uloga (SR)',
            'role.en' => 'uloga (EN)',
            'bio.sr' => 'biografija (SR)',
            'bio.en' => 'biografija (EN)',
            'photo_media_id' => 'fotografija',
            'admin_note' => 'interna napomena',
            'sort_order' => 'redosled',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function attributesForModel(): array
    {
        $photo = $this->validated('photo_media_id');

        return [
            'name' => $this->validated('name'),
            'slug' => $this->validated('slug'),
            'role' => PricePlanRequest::translations($this->validated('role')),
            'bio' => PricePlanRequest::translations($this->validated('bio')),
            'photo_media_id' => $photo !== null ? (int) $photo : null,
            'is_demo' => $this->boolean('is_demo'),
            'admin_note' => $this->validated('admin_note'),
            'sort_order' => (int) ($this->validated('sort_order') ?? 0),
        ];
    }
}
