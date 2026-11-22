<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Rules\RealContentNeedsVerifiedLocation;
use App\Models\PricePlan;
use Illuminate\Foundation\Http\FormRequest;

class PricePlanDuplicateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('create', PricePlan::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $plan = $this->route('price');
        $isDemo = $plan instanceof PricePlan && $plan->is_demo;

        return [
            'location_id' => ['required', 'integer', 'exists:locations,id', new RealContentNeedsVerifiedLocation($isDemo)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['location_id' => 'ciljna lokacija'];
    }
}
