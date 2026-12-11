<?php

namespace App\Content;

/**
 * One club photo in public/ (see resources/content/gallery.php). The full
 * photo is the original file; the grid uses the smaller copies that
 * `php artisan fitsport:photo-sizes` writes next to it (sm/ and md/).
 */
final readonly class Photo
{
    /** Copies written for every photo, by longest edge in pixels. */
    public const SIZES = ['sm' => 480, 'md' => 960];

    /**
     * @param  array<string, string>  $alt  ['sr' => ..., 'en' => ...]
     */
    public function __construct(
        public int $id,
        public string $club,
        public string $folder,
        public string $name,
        private array $alt,
    ) {}

    /** Path of the original under public/, e.g. "img/big/img_8676.webp". */
    public function path(?string $size = null): string
    {
        return $size === null
            ? "{$this->folder}/{$this->name}.webp"
            : "{$this->folder}/{$size}/{$this->name}.webp";
    }

    /** Public URL of the original, or of a smaller copy (the original while the copy is missing). */
    public function url(?string $size = null): string
    {
        $path = $size !== null && is_file(public_path($this->path($size))) ? $this->path($size) : $this->path();

        return asset($path);
    }

    /** "url 480w, url 960w, url 1200w" over the copies that exist and the original. */
    public function srcset(): string
    {
        $width = $this->dimensions()[0] ?? null;
        $sources = [];

        foreach (self::SIZES as $size => $edge) {
            if (($width === null || $edge < $width) && is_file(public_path($this->path($size)))) {
                $sources[] = asset($this->path($size)).' '.$edge.'w';
            }
        }

        if ($width !== null) {
            $sources[] = asset($this->path()).' '.$width.'w';
        }

        return implode(', ', $sources);
    }

    public function alt(string $locale): string
    {
        return (string) ContentFiles::localized($this->alt, $locale);
    }

    /**
     * Width and height of the original, read once per file.
     *
     * @return array{0: int, 1: int}|null
     */
    public function dimensions(): ?array
    {
        static $cache = [];
        $file = public_path($this->path());

        if (! array_key_exists($file, $cache)) {
            $size = is_file($file) ? @getimagesize($file) : false;
            $cache[$file] = $size ? [(int) $size[0], (int) $size[1]] : null;
        }

        return $cache[$file];
    }
}
