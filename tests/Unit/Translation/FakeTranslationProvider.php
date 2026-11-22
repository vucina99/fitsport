<?php

namespace Tests\Unit\Translation;

use App\Contracts\TranslationProvider;
use App\Services\Translation\TranslationException;

/**
 * In-memory provider for tests: prefixes each text with "[EN] ".
 */
class FakeTranslationProvider implements TranslationProvider
{
    /** @var list<array{texts: array<string, string>, from: string, to: string}> */
    public array $calls = [];

    public function __construct(
        private readonly bool $configured = true,
        private readonly bool $fail = false,
    ) {}

    public function isConfigured(): bool
    {
        return $this->configured;
    }

    public function translate(array $texts, string $from, string $to): array
    {
        $this->calls[] = compact('texts', 'from', 'to');

        if ($this->fail) {
            throw new TranslationException('Fake provider failure.');
        }

        return array_map(fn (string $t) => '[EN] '.$t, $texts);
    }
}
