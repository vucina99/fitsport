<?php

namespace App\Http\Requests\Admin;

use App\Enums\ContentStatus;
use App\Enums\PriceUnit;
use App\Http\Requests\Admin\Rules\RealContentNeedsVerifiedLocation;
use App\Models\PricePlan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PricePlanRequest extends FormRequest
{
    public const MAX_PRICE = 1_000_000;

    public function authorize(): bool
    {
        $plan = $this->route('price');

        return $plan instanceof PricePlan
            ? (bool) $this->user()?->can('update', $plan)
            : (bool) $this->user()?->can('create', PricePlan::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'location_id' => ['required', 'integer', 'exists:locations,id', new RealContentNeedsVerifiedLocation($this->boolean('is_demo'))],
            'price_category_id' => ['required', 'integer', 'exists:price_categories,id'],
            'name' => ['required', 'array'],
            'name.sr' => ['required', 'string', 'max:150'],
            'name.en' => ['nullable', 'string', 'max:150', 'required_if:english_confirmed,true'],
            'description' => ['nullable', 'array'],
            'description.sr' => ['nullable', 'string', 'max:1000'],
            'description.en' => ['nullable', 'string', 'max:1000'],
            'conditions' => ['nullable', 'array'],
            'conditions.sr' => ['nullable', 'string', 'max:1000'],
            'conditions.en' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'integer', 'min:0', 'max:'.self::MAX_PRICE],
            'unit' => ['required', Rule::enum(PriceUnit::class)],
            'valid_from' => ['nullable', 'date_format:Y-m-d'],
            'valid_until' => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('valid_from'), ['after_or_equal:valid_from'])],
            'is_featured' => ['boolean'],
            'is_demo' => ['boolean'],
            'needs_confirmation' => ['boolean'],
            'confirmation_note' => ['nullable', 'string', 'max:1000'],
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
            'valid_until.after_or_equal' => 'Datum "važi do" ne može biti pre datuma "važi od".',
            'price.min' => 'Cena ne može biti negativna.',
            'price.max' => 'Cena može biti najviše 1.000.000 RSD.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'location_id' => 'lokacija',
            'price_category_id' => 'kategorija',
            'name.sr' => 'naziv (SR)',
            'name.en' => 'naziv (EN)',
            'description.sr' => 'opis (SR)',
            'description.en' => 'opis (EN)',
            'conditions.sr' => 'uslovi (SR)',
            'conditions.en' => 'uslovi (EN)',
            'price' => 'cena',
            'unit' => 'jedinica',
            'valid_from' => 'važi od',
            'valid_until' => 'važi do',
            'confirmation_note' => 'interna napomena',
            'sort_order' => 'redosled',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function attributesForModel(): array
    {
        return [
            'location_id' => (int) $this->validated('location_id'),
            'price_category_id' => (int) $this->validated('price_category_id'),
            'name' => self::translations($this->validated('name')),
            'description' => self::translations($this->validated('description')),
            'conditions' => self::translations($this->validated('conditions')),
            'price' => (int) $this->validated('price'),
            'unit' => $this->validated('unit'),
            'valid_from' => $this->validated('valid_from'),
            'valid_until' => $this->validated('valid_until'),
            'is_featured' => $this->boolean('is_featured'),
            'is_demo' => $this->boolean('is_demo'),
            'needs_confirmation' => $this->boolean('needs_confirmation'),
            'confirmation_note' => $this->validated('confirmation_note'),
            'sort_order' => (int) ($this->validated('sort_order') ?? 0),
        ];
    }

    /**
     * Drops empty locales so an empty field is stored as missing, not as "".
     *
     * @param  array<string, mixed>|null  $values
     * @return array<string, string>
     */
    public static function translations(?array $values): array
    {
        return array_filter($values ?? [], fn ($v) => $v !== null && $v !== '');
    }
}
