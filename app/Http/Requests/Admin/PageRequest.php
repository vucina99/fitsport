<?php

namespace App\Http\Requests\Admin;

use App\Enums\ContentStatus;
use App\Models\Page;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Editorial copy of a fixed page key (pages are never created or deleted in the CMS).
 */
class PageRequest extends FormRequest
{
    public function authorize(): bool
    {
        $page = $this->route('page');

        return $page instanceof Page && (bool) $this->user()?->can('update', $page);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'array'],
            'title.sr' => ['required', 'string', 'max:160'],
            'title.en' => ['nullable', 'string', 'max:160', 'required_if:english_confirmed,true'],
            'lead' => ['nullable', 'array'],
            'lead.sr' => ['nullable', 'string', 'max:600'],
            'lead.en' => ['nullable', 'string', 'max:600'],
            'body' => ['nullable', 'array'],
            'body.sr' => ['nullable', 'string', 'max:60000'],
            'body.en' => ['nullable', 'string', 'max:60000'],
            'seo_title' => ['nullable', 'array'],
            'seo_title.sr' => ['nullable', 'string', 'max:70'],
            'seo_title.en' => ['nullable', 'string', 'max:70'],
            'seo_description' => ['nullable', 'array'],
            'seo_description.sr' => ['nullable', 'string', 'max:170'],
            'seo_description.en' => ['nullable', 'string', 'max:170'],
            'is_indexable' => ['boolean'],
            'status' => ['required', Rule::enum(ContentStatus::class)],
            'english_confirmed' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title.sr' => 'naslov (SR)',
            'title.en' => 'naslov (EN)',
            'lead.sr' => 'uvod (SR)',
            'lead.en' => 'uvod (EN)',
            'body.sr' => 'tekst (SR)',
            'body.en' => 'tekst (EN)',
            'seo_title.sr' => 'SEO naslov (SR)',
            'seo_title.en' => 'SEO naslov (EN)',
            'seo_description.sr' => 'SEO opis (SR)',
            'seo_description.en' => 'SEO opis (EN)',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function attributesForModel(): array
    {
        $attributes = ['is_indexable' => $this->boolean('is_indexable')];

        foreach (['title', 'lead', 'body', 'seo_title', 'seo_description'] as $field) {
            $values = $this->validated($field);
            $attributes[$field] = TranslatedInput::normalize(is_array($values) ? $values : null);
        }

        return $attributes;
    }
}
