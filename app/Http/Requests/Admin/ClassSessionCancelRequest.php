<?php

namespace App\Http\Requests\Admin;

use App\Models\ClassSession;
use Illuminate\Foundation\Http\FormRequest;

class ClassSessionCancelRequest extends FormRequest
{
    public function authorize(): bool
    {
        $session = $this->route('session');

        return $session instanceof ClassSession && (bool) $this->user()?->can('update', $session);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason_sr' => ['required', 'string', 'max:300'],
            'reason_en' => ['nullable', 'string', 'max:300'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'reason_sr' => 'razlog otkazivanja (SR)',
            'reason_en' => 'razlog otkazivanja (EN)',
        ];
    }
}
