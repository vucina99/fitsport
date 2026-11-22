<?php

namespace App\Http\Requests\Admin;

use App\Models\Location;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Seven weekly rows (ISO day 1 = Monday ... 7 = Sunday), Europe/Belgrade local time.
 */
class OpeningHoursRequest extends FormRequest
{
    public function authorize(): bool
    {
        $location = $this->route('location');

        return $location instanceof Location && (bool) $this->user()?->can('update', $location);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'hours' => ['required', 'array', 'size:7'],
            'hours.*' => ['required', 'array'],
            'hours.*.day_of_week' => ['required', 'integer', 'between:1,7', 'distinct'],
            'hours.*.is_closed' => ['boolean'],
            'hours.*.opens_at' => ['nullable', 'date_format:H:i'],
            'hours.*.closes_at' => ['nullable', 'date_format:H:i'],
            'hours.*.note' => ['nullable', 'array'],
            'hours.*.note.sr' => ['nullable', 'string', 'max:120'],
            'hours.*.note.en' => ['nullable', 'string', 'max:120'],
        ];
    }

    /**
     * Open days need both times and closing must come after opening.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $errors = $validator->errors();

                foreach ((array) $this->input('hours', []) as $index => $row) {
                    // Rows with format errors already have a message; closed days need no times.
                    if (! is_array($row)
                        || $errors->has("hours.{$index}.*")
                        || filter_var($row['is_closed'] ?? false, FILTER_VALIDATE_BOOL)) {
                        continue;
                    }

                    $opens = (string) ($row['opens_at'] ?? '');
                    $closes = (string) ($row['closes_at'] ?? '');

                    if ($opens === '') {
                        $validator->errors()->add("hours.{$index}.opens_at", 'Unesite vreme otvaranja ili označite da je zatvoreno.');
                    }

                    if ($closes === '') {
                        $validator->errors()->add("hours.{$index}.closes_at", 'Unesite vreme zatvaranja ili označite da je zatvoreno.');
                    }

                    // "HH:MM" strings compare correctly as text.
                    if ($opens !== '' && $closes !== '' && strcmp($closes, $opens) <= 0) {
                        $validator->errors()->add("hours.{$index}.closes_at", 'Vreme zatvaranja mora biti posle vremena otvaranja.');
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'hours.*.opens_at' => 'vreme otvaranja',
            'hours.*.closes_at' => 'vreme zatvaranja',
            'hours.*.note.sr' => 'napomena (SR)',
            'hours.*.note.en' => 'napomena (EN)',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'hours.size' => 'Radno vreme mora sadržati svih 7 dana.',
            'hours.*.opens_at.date_format' => 'Vreme unesite u formatu SS:MM (npr. 06:30).',
            'hours.*.closes_at.date_format' => 'Vreme unesite u formatu SS:MM (npr. 23:00).',
        ];
    }

    /**
     * @return list<array{day_of_week: int, is_closed: bool, opens_at: ?string, closes_at: ?string, note: array{sr: string, en: string}}>
     */
    public function rows(): array
    {
        return collect((array) $this->validated('hours'))
            ->map(function (array $row) {
                $closed = (bool) ($row['is_closed'] ?? false);

                return [
                    'day_of_week' => (int) $row['day_of_week'],
                    'is_closed' => $closed,
                    'opens_at' => $closed ? null : $row['opens_at'],
                    'closes_at' => $closed ? null : $row['closes_at'],
                    'note' => [
                        'sr' => trim((string) ($row['note']['sr'] ?? '')),
                        'en' => trim((string) ($row['note']['en'] ?? '')),
                    ],
                ];
            })
            ->sortBy('day_of_week')
            ->values()
            ->all();
    }
}
