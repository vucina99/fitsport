<?php

namespace App\Http\Requests\Admin;

use App\Models\PriceCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Price categories have no translation review workflow, so both languages are required.
 */
class PriceCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $category = $this->route('priceCategory');

        return $category instanceof PriceCategory
            ? (bool) $this->user()?->can('update', $category)
            : (bool) $this->user()?->can('create', PriceCategory::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $category = $this->route('priceCategory');

        return [
            'slug' => [
                'required', 'string', 'max:80', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('price_categories', 'slug')->ignore($category instanceof PriceCategory ? $category->id : null),
            ],
            'name' => ['required', 'array'],
            'name.sr' => ['required', 'string', 'max:120'],
            'name.en' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'array'],
            'description.sr' => ['nullable', 'string', 'max:500'],
            'description.en' => ['nullable', 'string', 'max:500', 'required_with:description.sr'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['slug.regex' => 'Slug sme da sadrži samo mala slova bez dijakritika, brojeve i crtice.'];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'slug' => 'slug',
            'name.sr' => 'naziv (SR)',
            'name.en' => 'naziv (EN)',
            'description.sr' => 'opis (SR)',
            'description.en' => 'opis (EN)',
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
            'description' => PricePlanRequest::translations($this->validated('description')),
            'sort_order' => (int) ($this->validated('sort_order') ?? 0),
        ];
    }
}
