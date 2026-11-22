<?php

namespace App\Services\Translation;

use App\Contracts\TranslationProvider;

/**
 * Default provider: no automatic translation. Content stays
 * `needs_translation` until an editor writes and confirms the English text.
 */
class NullTranslationProvider implements TranslationProvider
{
    public function isConfigured(): bool
    {
        return false;
    }

    public function translate(array $texts, string $from, string $to): array
    {
        throw new TranslationException('No translation provider is configured.');
    }
}
