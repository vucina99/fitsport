<?php

namespace App\Http\Requests\Admin;

use App\Enums\ContentStatus;
use App\Models\Faq;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FaqRequest extends FormRequest
{
    public function authorize(): bool
    {
        $faq = $this->route('faq');

        return $faq instanceof Faq
            ? (bool) $this->user()?->can('update', $faq)
            : (bool) $this->user()?->can('create', Faq::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'question' => ['required', 'array'],
            'question.sr' => ['required', 'string', 'max:300'],
            'question.en' => ['nullable', 'string', 'max:300', 'required_if:english_confirmed,true'],
            'answer' => ['required', 'array'],
            'answer.sr' => ['required', 'string', 'max:3000'],
            'answer.en' => ['nullable', 'string', 'max:3000', 'required_if:english_confirmed,true'],
            'category' => ['nullable', 'string', 'max:60'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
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
            'question.sr' => 'pitanje (SR)',
            'question.en' => 'pitanje (EN)',
            'answer.sr' => 'odgovor (SR)',
            'answer.en' => 'odgovor (EN)',
            'category' => 'kategorija',
            'sort_order' => 'redosled',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function attributesForModel(): array
    {
        return [
            // Both locales always sent, so clearing the English text really removes it.
            'question' => TranslatedInput::normalize($this->validated('question')),
            'answer' => TranslatedInput::normalize($this->validated('answer')),
            'category' => $this->validated('category'),
            'sort_order' => (int) ($this->validated('sort_order') ?? 0),
        ];
    }
}
