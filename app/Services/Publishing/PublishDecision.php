<?php

namespace App\Services\Publishing;

/**
 * Result of PublishGuard::check(). `reason` is a Serbian message for the admin UI.
 */
final class PublishDecision
{
    private function __construct(
        public readonly bool $allowed,
        public readonly ?string $reason,
    ) {}

    public static function allow(): self
    {
        return new self(true, null);
    }

    public static function deny(string $reason): self
    {
        return new self(false, $reason);
    }
}
