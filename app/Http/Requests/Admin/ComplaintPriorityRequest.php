<?php

namespace App\Http\Requests\Admin;

use App\Enums\ComplaintPriority;
use App\Models\Complaint;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Internal triage priority.
 */
class ComplaintPriorityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $complaint = $this->route('complaint');

        return $complaint instanceof Complaint && (bool) $this->user()?->can('update', $complaint);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'priority' => ['required', Rule::enum(ComplaintPriority::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['priority' => 'prioritet'];
    }
}
