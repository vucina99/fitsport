<?php

namespace App\Support;

use Illuminate\Foundation\Vite;
use Throwable;

/**
 * Font files worth preloading on every page (Archivo Latin + Latin Extended for č ć š ž đ,
 * and the Michroma display face). Resolved through the Vite manifest; a font that cannot be
 * resolved is skipped instead of printing an empty href or failing the whole page.
 */
final class FontPreloads
{
    /** Source paths as Vite knows them (keys in the build manifest). */
    public const FILES = [
        'node_modules/@fontsource-variable/archivo/files/archivo-latin-wdth-normal.woff2',
        'node_modules/@fontsource-variable/archivo/files/archivo-latin-ext-wdth-normal.woff2',
        'node_modules/@fontsource/michroma/files/michroma-latin-400-normal.woff2',
    ];

    public function __construct(private readonly Vite $vite) {}

    /**
     * @return list<string>
     */
    public function urls(): array
    {
        $urls = [];

        foreach (self::FILES as $file) {
            try {
                $url = (string) $this->vite->asset($file);
            } catch (Throwable $exception) {
                // Missing manifest or a renamed font file must not take the page down.
                report($exception);

                continue;
            }

            if ($url !== '') {
                $urls[] = $url;
            }
        }

        return $urls;
    }
}
