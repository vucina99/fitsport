<?php

namespace App\Content;

use Carbon\CarbonImmutable;

/**
 * One group class on one date, from the weekly timetable. Times are local
 * (fitsport.timezone).
 */
final readonly class ClassSlot
{
    /**
     * @param  array<string, string>|null  $note  ['sr' => ..., 'en' => ...]
     */
    public function __construct(
        public int $id,
        public Club $club,
        public Programme $programme,
        public ?string $coachSlug,
        public ?string $coach,
        public CarbonImmutable $startsAt,
        public CarbonImmutable $endsAt,
        private ?array $note = null,
    ) {}

    public function note(string $locale): ?string
    {
        $value = ContentFiles::localized($this->note, $locale);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
