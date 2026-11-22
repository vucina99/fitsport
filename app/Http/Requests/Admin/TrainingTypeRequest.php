<?php

namespace App\Http\Requests\Admin;

use App\Enums\ContentStatus;
use App\Models\TrainingType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TrainingTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $type = $this->route('trainingType');

        return $type instanceof TrainingType
            ? (bool) $this->user()?->can('update', $type)
            : (bool) $this->user()?->can('create', TrainingType::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $type = $this->route('trainingType');

        return [
            'slug' => [
                'required', 'string', 'max:80', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('training_types', 'slug')->ignore($type instanceof TrainingType ? $type->id : null),
            ],
            'name' => ['required', 'array'],
            'name.sr' => ['required', 'string', 'max:120'],
            'name.en' => ['nullable', 'string', 'max:120', 'required_if:english_confirmed,true'],
            'summary' => ['nullable', 'array'],
            'summary.sr' => ['nullable', 'string', 'max:300'],
            'summary.en' => ['nullable', 'string', 'max:300'],
            'description' => ['nullable', 'array'],
            'description.sr' => ['nullable', 'string', 'max:20000'],
            'description.en' => ['nullable', 'string', 'max:20000'],
            'intensity' => ['required', 'integer', 'between:1,3'],
            'duration_minutes' => ['required', 'integer', 'between:15,240'],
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
            'duration_minutes.between' => 'Trajanje mora biti između 15 i 240 minuta.',
            'intensity.between' => 'Intenzitet mora biti 1, 2 ili 3.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name.sr' => 'naziv (SR)',
            'name.en' => 'naziv (EN)',
            'summary.sr' => 'kratak opis (SR)',
            'summary.en' => 'kratak opis (EN)',
            'description.sr' => 'opis (SR)',
            'description.en' => 'opis (EN)',
            'intensity' => 'intenzitet',
            'duration_minutes' => 'trajanje',
            'admin_note' => 'interna napomena',
            'sort_order' => 'redosled',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function attributesForModel(): array
    {
        return [
            'slug' => $this->validated('slug'),
            'name' => PricePlanRequest::translations($this->validated('name')),
            'summary' => PricePlanRequest::translations($this->validated('summary')),
            'description' => PricePlanRequest::translations($this->validated('description')),
            'intensity' => (int) $this->validated('intensity'),
            'duration_minutes' => (int) $this->validated('duration_minutes'),
            'is_demo' => $this->boolean('is_demo'),
            'admin_note' => $this->validated('admin_note'),
            'sort_order' => (int) ($this->validated('sort_order') ?? 0),
        ];
    }
}
