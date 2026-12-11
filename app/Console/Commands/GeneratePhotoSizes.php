<?php

namespace App\Console\Commands;

use App\Content\Gallery;
use App\Content\Photo;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;

/**
 * Writes the smaller copies of every club photo listed in
 * resources/content/gallery.php (sm/ 480 px and md/ 960 px next to the
 * original), so the gallery grid never loads a full photo. Run it after
 * adding photos and commit the files it writes.
 */
#[Signature('fitsport:photo-sizes {--force : Write every copy again, even when it is up to date}')]
#[Description('Write the small gallery copies (sm/, md/) of the club photos in public/img')]
class GeneratePhotoSizes extends Command
{
    private const QUALITY = 80;

    public function handle(Gallery $gallery, ImageManager $images): int
    {
        $written = 0;
        $missing = 0;

        foreach ($gallery->photos() as $photo) {
            $original = public_path($photo->path());
            if (! is_file($original)) {
                $this->error("Missing photo: {$photo->path()}");
                $missing++;

                continue;
            }

            foreach (Photo::SIZES as $size => $edge) {
                $target = public_path($photo->path($size));
                if (! $this->option('force') && is_file($target) && filemtime($target) >= filemtime($original)) {
                    continue;
                }

                if (! is_dir(dirname($target))) {
                    mkdir(dirname($target), 0755, true);
                }

                $image = $images->decodePath($original);
                $image->scaleDown($edge, $edge);
                file_put_contents($target, (string) $image->encode(new WebpEncoder(quality: self::QUALITY, strip: true)));
                $written++;
            }
        }

        $this->info("Copies written: {$written}.");

        return $missing === 0 ? self::SUCCESS : self::FAILURE;
    }
}
