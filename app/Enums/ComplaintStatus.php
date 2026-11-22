<?php

namespace App\Enums;

/**
 * Workflow state of a complaint or suggestion.
 */
enum ComplaintStatus: string
{
    case New = 'new';
    case InReview = 'in_review';
    case Resolved = 'resolved';
    case Closed = 'closed';

    /** Serbian label for the admin UI. */
    public function label(): string
    {
        return match ($this) {
            self::New => 'Novo',
            self::InReview => 'U obradi',
            self::Resolved => 'Rešeno',
            self::Closed => 'Zatvoreno',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** Statuses that count as finished (resolved_at is set, retention applies). */
    public function isFinal(): bool
    {
        return $this === self::Resolved || $this === self::Closed;
    }
}
