<?php

namespace App\Http\Requests\Admin;

use App\Enums\MediaCollection;
use App\Models\Location;
use App\Models\Media;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * First line of defence for uploads (extension, real content type, size,
 * dimensions). MediaUploadService checks the image signature again and
 * re-encodes every file, so nothing uploaded is ever stored as-is.
 */
class MediaUploadRequest extends FormRequest
{
    public const MAX_FILES = 20;

    public function authorize(): bool
    {
        return (bool) $this->user()?->can('create', Media::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxKb = (int) config('fitsport.uploads.max_kb', 8192);
        $mimes = implode(',', (array) config('fitsport.uploads.mimes', ['jpg', 'jpeg', 'png', 'webp']));

        return [
            'files' => ['required', 'array', 'min:1', 'max:'.self::MAX_FILES],
            'files.*' => [
                'required', 'file', 'mimes:'.$mimes, 'max:'.$maxKb,
                'dimensions:min_width=16,min_height=16,max_width=12000,max_height=12000',
            ],
            'collection' => ['required', Rule::enum(MediaCollection::class)],
            'location_id' => ['nullable', 'integer', Rule::exists(Location::class, 'id')],
            'is_demo' => ['boolean'],
            'credit' => ['nullable', 'string', 'max:255'],
            'license' => ['nullable', 'string', 'max:255'],
            'source_url' => ['nullable', 'string', 'max:2048', 'url:http,https'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $maxMb = intdiv((int) config('fitsport.uploads.max_kb', 8192), 1024);

        return [
            'files.required' => 'Izaberite bar jednu sliku.',
            'files.max' => 'Odjednom možete otpremiti najviše '.self::MAX_FILES.' slika.',
            'files.*.mimes' => 'Dozvoljeni formati su JPG, PNG i WebP.',
            'files.*.max' => "Slika je veća od dozvoljenih {$maxMb} MB.",
            'files.*.dimensions' => 'Dimenzije slike nisu dozvoljene.',
            'files.*.file' => 'Otpremanje datoteke nije uspelo.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'collection' => 'kolekcija',
            'location_id' => 'lokacija',
            'credit' => 'autor',
            'license' => 'licenca',
            'source_url' => 'izvor',
        ];
    }

    /**
     * Attributes applied to every uploaded file.
     *
     * @return array<string, mixed>
     */
    public function sharedAttributes(): array
    {
        return [
            'collection' => $this->validated('collection'),
            'location_id' => $this->validated('location_id'),
            'is_demo' => $this->boolean('is_demo'),
            'credit' => $this->validated('credit') ?: null,
            'license' => $this->validated('license') ?: null,
            'source_url' => $this->validated('source_url') ?: null,
        ];
    }
}
