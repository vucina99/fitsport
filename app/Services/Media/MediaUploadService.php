<?php

namespace App\Services\Media;

use App\Enums\MediaCollection;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Encoders\PngEncoder;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\EncoderInterface;
use Throwable;

/**
 * Validates and stores an uploaded image:
 * - checks size, real image signature (getimagesize) and MIME allow-list,
 * - re-encodes the original (applies EXIF orientation, strips metadata),
 * - writes WebP variants (sm/md/lg) under media/{yyyy}/{mm}/{uuid},
 * - persists a Media record; files are removed again if the insert fails.
 */
class MediaUploadService
{
    /** Attributes the caller may set on the Media record. */
    private const ATTRIBUTES = ['alt', 'caption', 'credit', 'license', 'source_url', 'is_demo', 'collection', 'location_id', 'sort_order'];

    /** Width and height every news cover is cropped to (16:9). */
    public const NEWS_COVER = [1600, 900];

    /**
     * @param  array<string, mixed>  $config  fitsport.uploads
     */
    public function __construct(
        private readonly ImageManager $images,
        private readonly array $config,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes  alt (['sr'=>..,'en'=>..]), caption, credit, license, source_url, is_demo, collection, location_id, sort_order
     *
     * @throws ValidationException
     */
    public function upload(UploadedFile $file, array $attributes = [], ?User $uploader = null): Media
    {
        $info = $this->validate($file);
        $diskName = $this->config['disk'] ?? 'public';
        $disk = Storage::disk($diskName);

        $directory = 'media/'.now()->format('Y').'/'.now()->format('m');
        $uuid = (string) Str::uuid();
        $extension = $this->extensionFor($info['mime']);
        $written = [];

        try {
            $image = $this->images->decodePath($file->getRealPath());
            $image->orient();

            // News covers share one frame: centre-cropped to 16:9 (1600x900), never upscaled.
            $collection = $attributes['collection'] ?? MediaCollection::General;
            if ($collection === MediaCollection::News || $collection === MediaCollection::News->value) {
                [$coverWidth, $coverHeight] = self::NEWS_COVER;
                $image->coverDown($coverWidth, $coverHeight);
            }

            $maxWidth = (int) ($this->config['original_max_width'] ?? 2400);
            if ($image->width() > $maxWidth) {
                $image->scaleDown(width: $maxWidth);
            }

            $originalPath = "{$directory}/{$uuid}.{$extension}";
            $encoded = (string) $image->encode($this->encoderFor($info['mime']));
            $disk->put($originalPath, $encoded);
            $written[] = $originalPath;

            $width = $image->width();
            $height = $image->height();

            $variants = [];
            foreach ($this->config['variants'] ?? [] as $size => $variantWidth) {
                $variant = clone $image;
                $variant->scaleDown(width: (int) $variantWidth);
                $path = "{$directory}/{$uuid}-{$size}.webp";
                $disk->put($path, (string) $variant->encode(new WebpEncoder(quality: (int) ($this->config['quality'] ?? 82), strip: true)));
                $variants[$size] = $path;
                $written[] = $path;
            }

            return DB::transaction(fn () => Media::query()->create(Arr::only($attributes, self::ATTRIBUTES) + [
                'disk' => $diskName,
                'path' => $originalPath,
                'variants' => $variants,
                'mime' => $info['mime'],
                'size' => strlen($encoded),
                'width' => $width,
                'height' => $height,
                'collection' => $collection instanceof MediaCollection ? $collection : MediaCollection::from($collection),
                'uploaded_by' => $uploader?->getKey(),
            ]));
        } catch (ValidationException $e) {
            $disk->delete($written);
            throw $e;
        } catch (Throwable $e) {
            $disk->delete($written);
            Log::warning('Media upload failed.', ['exception' => $e::class]);

            throw ValidationException::withMessages(['file' => 'Slika nije mogla da se obradi. Pokušajte sa drugom datotekom.']);
        }
    }

    /**
     * Delete the record and every stored file.
     */
    public function delete(Media $media): void
    {
        $paths = $media->allPaths();
        $disk = $media->disk;

        DB::transaction(fn () => $media->delete());

        Storage::disk($disk)->delete($paths);
    }

    /**
     * @return array{mime: string, width: int, height: int}
     *
     * @throws ValidationException
     */
    private function validate(UploadedFile $file): array
    {
        if (! $file->isValid()) {
            throw ValidationException::withMessages(['file' => 'Otpremanje datoteke nije uspelo.']);
        }

        $maxBytes = (int) ($this->config['max_kb'] ?? 8192) * 1024;
        if ($file->getSize() > $maxBytes) {
            throw ValidationException::withMessages(['file' => 'Slika je veća od dozvoljenih '.intdiv($maxBytes, 1024 * 1024).' MB.']);
        }

        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, $this->config['mimes'] ?? [], true)) {
            throw ValidationException::withMessages(['file' => 'Dozvoljeni formati su JPG, PNG i WebP.']);
        }

        $info = @getimagesize($file->getRealPath());
        if ($info === false || empty($info['mime'])) {
            throw ValidationException::withMessages(['file' => 'Datoteka nije ispravna slika.']);
        }

        $mime = strtolower($info['mime']);
        if (! in_array($mime, $this->config['mime_types'] ?? [], true)) {
            throw ValidationException::withMessages(['file' => 'Dozvoljeni formati su JPG, PNG i WebP.']);
        }

        if ($info[0] < 1 || $info[1] < 1 || (int) ($this->config['max_pixels'] ?? 40_000_000) < $info[0] * $info[1]) {
            throw ValidationException::withMessages(['file' => 'Dimenzije slike nisu dozvoljene.']);
        }

        return ['mime' => $mime, 'width' => (int) $info[0], 'height' => (int) $info[1]];
    }

    private function encoderFor(string $mime): EncoderInterface
    {
        $quality = (int) ($this->config['quality'] ?? 82);

        return match ($mime) {
            'image/png' => new PngEncoder(strip: true),
            'image/webp' => new WebpEncoder(quality: $quality, strip: true),
            default => new JpegEncoder(quality: $quality, progressive: true, strip: true),
        };
    }

    private function extensionFor(string $mime): string
    {
        return match ($mime) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };
    }
}
