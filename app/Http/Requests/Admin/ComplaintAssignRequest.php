<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Assign to an active CMS account that works the inbox (or null to unassign).
 */
class ComplaintAssignRequest extends FormRequest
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
            'user_id' => [
                'nullable', 'integer',
                Rule::exists(User::class, 'id')->where('is_active', true)->whereIn('role', UserRole::inboxValues()),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['user_id' => 'zadužena osoba'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['user_id.exists' => 'Izaberite aktivan nalog.'];
    }
}
