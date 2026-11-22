<?php

namespace App\Http\Requests\Admin;

use App\Enums\TranslationStatus;
use App\Http\Controllers\Admin\TranslationQueueController;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filters for the translation review queue.
 */
class TranslationQueueRequest extends FormRequest
{
    public function authorize(): bool
    {
        // The queue leads to content editors, so reception has no use for it.
        return (bool) $this->user()?->canManageContent();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['nullable', 'string', Rule::in(array_keys(TranslationQueueController::TYPES))],
            'status' => ['nullable', 'string', Rule::in(array_values(array_diff(TranslationStatus::values(), [TranslationStatus::Approved->value])))],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
