<?php

namespace App\Http\Requests\Admin;

/**
 * Normalises SR/EN form input for translatable columns. Both locales are always
 * returned (empty values as null) so clearing the English text really removes it.
 */
final class TranslatedInput
{
    /**
     * @param  array<string, mixed>|null  $values
     * @return array{sr: string|null, en: string|null}
     */
    public static function normalize(?array $values): array
    {
        $clean = fn ($v): ?string => is_string($v) && trim($v) !== '' ? trim($v) : null;

        return ['sr' => $clean($values['sr'] ?? null), 'en' => $clean($values['en'] ?? null)];
    }
}
