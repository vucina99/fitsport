<?php

namespace App\Services\Media;

use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Checks the things a hosting server most often gets wrong for photo uploads:
 * PHP upload limits, GD with JPEG/PNG/WebP, a writable storage folder and the
 * public/storage link. Each problem comes back as one plain Serbian sentence
 * with the fix, for the admin dashboard and `php artisan fitsport:upload-check`.
 */
class UploadDiagnostics
{
    /** Smallest PHP upload limit that still takes an ordinary phone photo. */
    public const MIN_UPLOAD_KB = 8 * 1024;

    /**
     * @return list<string>
     */
    public function problems(): array
    {
        $problems = [];

        $upload = self::iniKilobytes('upload_max_filesize');
        $post = self::iniKilobytes('post_max_size');
        if ($upload !== null && $upload < self::MIN_UPLOAD_KB) {
            $problems[] = 'PHP prima slike do '.self::mb($upload).' (upload_max_filesize). Na hostingu postavite najmanje 10M.';
        }
        if ($post !== null && $post < self::MIN_UPLOAD_KB + 1024) {
            $problems[] = 'PHP prima formu do '.self::mb($post).' (post_max_size). Na hostingu postavite najmanje 12M.';
        }

        if (! extension_loaded('gd')) {
            $problems[] = 'PHP nema GD ekstenziju za obradu slika. Uključite "gd" u PHP podešavanjima hostinga.';
        } else {
            $gd = gd_info();
            foreach (['JPEG Support' => 'JPG', 'PNG Support' => 'PNG', 'WebP Support' => 'WebP'] as $key => $label) {
                if (empty($gd[$key])) {
                    $problems[] = "PHP GD nema podršku za {$label} slike. Na hostingu izaberite PHP verziju sa GD i {$label} podrškom.";
                }
            }
        }

        $disk = (string) config('fitsport.uploads.disk', 'public');
        if (! $this->storageWritable($disk)) {
            $problems[] = 'Folder storage/app/public nije upisiv. Dajte PHP-u dozvolu za pisanje (npr. 775 na storage).';
        }

        if ($disk === 'public' && ! $this->publicLinkWorks()) {
            $problems[] = 'Nedostaje link public/storage, pa se otpremljene slike ne vide na sajtu. Pokrenite "php artisan storage:link".';
        }

        return $problems;
    }

    /**
     * The largest cover the server really accepts, in KB: the app limit, capped by PHP's limits.
     */
    public static function maxUploadKilobytes(): int
    {
        $limits = array_filter([
            (int) config('fitsport.uploads.max_kb', 8192),
            self::iniKilobytes('upload_max_filesize'),
            // The rest of the news form travels in the same request.
            ($post = self::iniKilobytes('post_max_size')) !== null ? max($post - 512, 1) : null,
        ], fn (?int $limit) => $limit !== null && $limit > 0);

        return (int) min($limits);
    }

    /** php.ini shorthand ("2M", "512K", "1G") in KB; null when unlimited or unset. */
    public static function iniKilobytes(string $key): ?int
    {
        $value = trim((string) ini_get($key));
        if ($value === '' || $value === '0' || $value === '-1') {
            return null;
        }

        $number = (float) $value;

        return (int) match (strtoupper(substr($value, -1))) {
            'G' => $number * 1024 * 1024,
            'M' => $number * 1024,
            'K' => $number,
            default => $number / 1024,
        };
    }

    private static function mb(int $kilobytes): string
    {
        return rtrim(rtrim(number_format($kilobytes / 1024, 1, '.', ''), '0'), '.').' MB';
    }

    private function storageWritable(string $disk): bool
    {
        $probe = '.upload-check-'.bin2hex(random_bytes(4));

        try {
            $written = Storage::disk($disk)->put($probe, 'ok');
            Storage::disk($disk)->delete($probe);

            return $written === true;
        } catch (Throwable) {
            return false;
        }
    }

    private function publicLinkWorks(): bool
    {
        $link = public_path('storage');

        return is_dir($link) && realpath($link) === realpath(storage_path('app/public'));
    }
}
