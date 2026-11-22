<?php

namespace App\Contracts;

use App\Services\Translation\TranslationException;

/**
 * Produces draft translations. Output is always a draft for human review;
 * implementations must never be treated as error-free.
 */
interface TranslationProvider
{
    public function isConfigured(): bool;

    /**
     * @param  array<string, string>  $texts  key => source text (may contain HTML)
     * @return array<string, string> the same keys with translated text
     *
     * @throws TranslationException
     */
    public function translate(array $texts, string $from, string $to): array;
}
