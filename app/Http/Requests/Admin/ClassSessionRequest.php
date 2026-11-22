<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Rules\RealContentNeedsVerifiedLocation;
use App\Models\ClassSession;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Create one class or a weekly series. Date and time are Europe/Belgrade
 * wall-clock values; ClassScheduleService converts them to UTC.
 */
class ClassSessionRequest extends FormRequest
{
    public const MIN_DURATION = 15;

    public const MAX_DURATION = 240;

    public function authorize(): bool
    {
        return (bool) $this->user()?->can('create', ClassSession::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'location_id' => ['required', 'integer', 'exists:locations,id', new RealContentNeedsVerifiedLocation($this->boolean('is_demo'))],
            'training_type_id' => ['required', 'integer', 'exists:training_types,id'],
            'trainer_id' => ['nullable', 'integer', 'exists:trainers,id'],
            'date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'duration_minutes' => ['required', 'integer', 'between:'.self::MIN_DURATION.','.self::MAX_DURATION],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
            'is_demo' => ['boolean'],
            'note' => ['nullable', 'array'],
            'note.sr' => ['nullable', 'string', 'max:300'],
            'note.en' => ['nullable', 'string', 'max:300', 'required_with:note.sr'],
            'repeat_until' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'duration_minutes.between' => 'Trajanje mora biti između '.self::MIN_DURATION.' i '.self::MAX_DURATION.' minuta.',
            'repeat_until.after_or_equal' => 'Kraj ponavljanja ne može biti pre datuma prvog termina.',
            'note.en.required_with' => 'Unesite i englesku napomenu, jer se napomena prikazuje na oba jezika.',
            'start_time.date_format' => 'Vreme početka unesite u formatu SS:MM, na primer 18:00.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'location_id' => 'lokacija',
            'training_type_id' => 'program',
            'trainer_id' => 'trener',
            'date' => 'datum',
            'start_time' => 'vreme početka',
            'duration_minutes' => 'trajanje',
            'capacity' => 'kapacitet',
            'note.sr' => 'napomena (SR)',
            'note.en' => 'napomena (EN)',
            'repeat_until' => 'ponavljaj do',
        ];
    }

    public function after(): array
    {
        return [fn (Validator $validator) => $this->validateTiming($validator)];
    }

    protected function validateTiming(Validator $validator): void
    {
        if ($validator->errors()->hasAny(['date', 'start_time', 'duration_minutes'])) {
            return;
        }

        $date = (string) $this->input('date');
        $time = (string) $this->input('start_time');
        [$hours, $minutes] = array_map('intval', explode(':', $time));

        if ($hours * 60 + $minutes + (int) $this->input('duration_minutes') > 24 * 60) {
            $validator->errors()->add('duration_minutes', 'Termin mora da se završi istog dana (najkasnije u 24:00).');
        }

        $localStart = CarbonImmutable::createFromFormat('!Y-m-d H:i', "{$date} {$time}", $this->timezone());

        if ($localStart === false) {
            return;
        }

        // 02:00 to 02:59 on the last Sunday in March does not exist in Europe/Belgrade.
        if ($localStart->format('H:i') !== $time) {
            $validator->errors()->add('start_time', 'To vreme ne postoji tog dana zbog prelaska na letnje računanje vremena. Izaberite drugo vreme.');

            return;
        }

        if ($this->shouldRejectPast($localStart) && $localStart->lessThan(CarbonImmutable::now($this->timezone()))) {
            $validator->errors()->add('date', 'Termin ne može biti u prošlosti. Samo DEMO termini mogu imati prošli datum.');
        }

        $this->validateRepeat($validator);
    }

    protected function shouldRejectPast(CarbonImmutable $localStart): bool
    {
        return ! $this->boolean('is_demo');
    }

    protected function validateRepeat(Validator $validator): void
    {
        if (! $this->filled('repeat_until') || $validator->errors()->has('repeat_until')) {
            return;
        }

        $first = CarbonImmutable::createFromFormat('!Y-m-d', (string) $this->input('date'), $this->timezone());
        $until = CarbonImmutable::createFromFormat('!Y-m-d', (string) $this->input('repeat_until'), $this->timezone());

        if ($first === false || $until === false) {
            return;
        }

        $occurrences = intdiv((int) $first->diffInDays($until), 7) + 1;
        $max = (int) config('fitsport.schedule.max_series_weeks', 52);

        if ($occurrences > $max) {
            $validator->errors()->add('repeat_until', "Serija može imati najviše {$max} termina. Izaberite raniji datum završetka.");
        }
    }

    protected function timezone(): string
    {
        return (string) config('fitsport.timezone', 'Europe/Belgrade');
    }

    /**
     * Input for ClassScheduleService.
     *
     * @return array<string, mixed>
     */
    public function scheduleData(): array
    {
        $trainer = $this->validated('trainer_id');
        $capacity = $this->validated('capacity');

        return [
            'location_id' => (int) $this->validated('location_id'),
            'training_type_id' => (int) $this->validated('training_type_id'),
            'trainer_id' => $trainer !== null ? (int) $trainer : null,
            'date' => $this->validated('date'),
            'start_time' => $this->validated('start_time'),
            'duration_minutes' => (int) $this->validated('duration_minutes'),
            'capacity' => $capacity !== null ? (int) $capacity : null,
            'is_demo' => $this->boolean('is_demo'),
            'note' => PricePlanRequest::translations($this->validated('note')) ?: null,
        ];
    }

    public function repeatUntil(): ?CarbonImmutable
    {
        $until = $this->validated('repeat_until');

        return $until ? CarbonImmutable::createFromFormat('!Y-m-d', $until, $this->timezone()) : null;
    }
}
