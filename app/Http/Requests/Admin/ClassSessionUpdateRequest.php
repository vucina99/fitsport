<?php

namespace App\Http\Requests\Admin;

use App\Models\ClassSession;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/**
 * Edit one occurrence ("single") or this and every later occurrence in its
 * series ("future"). A series keeps its weekday rhythm, so the date only
 * applies to the single scope.
 */
class ClassSessionUpdateRequest extends ClassSessionRequest
{
    public const SCOPE_SINGLE = 'single';

    public const SCOPE_FUTURE = 'future';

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
            ...Arr::except(parent::rules(), ['repeat_until']),
            'is_full' => ['boolean'],
            'scope' => ['required', Rule::in([self::SCOPE_SINGLE, self::SCOPE_FUTURE])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [...parent::attributes(), 'scope' => 'obim izmene'];
    }

    /**
     * Past dates are only rejected when the start actually moves; editing the
     * note of a class that already happened is fine.
     */
    protected function shouldRejectPast(CarbonImmutable $localStart): bool
    {
        if ($this->boolean('is_demo')) {
            return false;
        }

        $session = $this->route('session');

        if (! $session instanceof ClassSession) {
            return true;
        }

        $current = $session->localStartsAt();

        return $this->scope() === self::SCOPE_FUTURE
            ? $current->format('H:i') !== $localStart->format('H:i')
            : ! $current->equalTo($localStart);
    }

    public function scope(): string
    {
        return (string) $this->input('scope', self::SCOPE_SINGLE);
    }

    /**
     * @return array<string, mixed>
     */
    public function scheduleData(): array
    {
        $data = parent::scheduleData() + ['is_full' => $this->boolean('is_full')];

        if ($this->scope() === self::SCOPE_FUTURE) {
            unset($data['date']);
        }

        return $data;
    }
}
