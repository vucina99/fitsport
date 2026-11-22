<?php

namespace App\Http\Requests\Admin;

use App\Models\ActivityLog;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Query filters for the read-only activity log.
 */
class ActivityFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('viewAny', ActivityLog::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'action' => ['nullable', 'string', 'max:60'],
            'user' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
