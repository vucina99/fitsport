<?php

namespace App\Content;

/**
 * The site's content lives in code: plain PHP arrays in resources/content.
 * Each file is read once per request. Change a file and deploy; there is no
 * database copy of it and no admin screen for it.
 */
class ContentFiles
{
    /** @var array<string, array<mixed>> */
    private array $loaded = [];

    public function __construct(private readonly string $directory) {}

    /**
     * @return array<mixed>
     */
    public function get(string $name): array
    {
        return $this->loaded[$name] ??= require $this->directory.DIRECTORY_SEPARATOR.$name.'.php';
    }

    /**
     * Replace one file's content for the rest of the request (used by tests).
     *
     * @param  array<mixed>  $content
     */
    public function set(string $name, array $content): void
    {
        $this->loaded[$name] = $content;
    }

    /**
     * Pick one language from a ['sr' => ..., 'en' => ...] value, falling back
     * to Serbian, the source language.
     *
     * @param  array<string, mixed>|null  $value
     */
    public static function localized(?array $value, string $locale): mixed
    {
        if ($value === null) {
            return null;
        }

        return $value[$locale] ?? $value[config('fitsport.source_locale', 'sr')] ?? null;
    }
}
