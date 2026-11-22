<?php

namespace App\Http\Requests\Admin;

use App\Models\Page;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Records that the current text of a legal page was approved by a responsible person.
 */
class PageLegalApprovalRequest extends FormRequest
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
            'confirmed' => ['accepted'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                /** @var Page $page */
                $page = $this->route('page');

                if (! $page->requires_legal_approval) {
                    $validator->errors()->add('confirmed', 'Ova stranica ne zahteva pravno odobrenje.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'confirmed.accepted' => 'Potvrdite da je pravni tekst pregledan i odobren.',
        ];
    }
}
