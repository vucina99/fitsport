<?php

namespace App\Http\Requests\Admin;

use App\Enums\NewsStatus;
use App\Models\NewsPost;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * News post input. published_at arrives as Europe/Belgrade wall-clock time
 * ("Y-m-d\TH:i" from <input type="datetime-local">) and is stored in UTC.
 * The cover photo is uploaded with the post (MediaUploadService checks the
 * image signature again and re-encodes it, cropped to 16:9).
 */
class NewsRequest extends FormRequest
{
    public const SLUG_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    public const DATE_FORMAT = 'Y-m-d\TH:i';

    public function authorize(): bool
    {
        $post = $this->route('post');

        return $post instanceof NewsPost
            ? (bool) $this->user()?->can('update', $post)
            : (bool) $this->user()?->can('create', NewsPost::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'array'],
            'title.sr' => ['required', 'string', 'max:200'],
            'title.en' => ['nullable', 'string', 'max:200', 'required_if:english_confirmed,true'],
            'slug' => ['required', 'array'],
            'slug.sr' => ['required', 'string', 'max:120', 'regex:'.self::SLUG_PATTERN],
            'slug.en' => ['nullable', 'string', 'max:120', 'regex:'.self::SLUG_PATTERN, 'required_if:english_confirmed,true'],
            'excerpt' => ['nullable', 'array'],
            'excerpt.sr' => ['nullable', 'string', 'max:500'],
            'excerpt.en' => ['nullable', 'string', 'max:500'],
            'body' => ['nullable', 'array'],
            'body.sr' => ['nullable', 'string', 'max:60000'],
            'body.en' => ['nullable', 'string', 'max:60000'],
            'seo_title' => ['nullable', 'array'],
            'seo_title.sr' => ['nullable', 'string', 'max:70'],
            'seo_title.en' => ['nullable', 'string', 'max:70'],
            'seo_description' => ['nullable', 'array'],
            'seo_description.sr' => ['nullable', 'string', 'max:170'],
            'seo_description.en' => ['nullable', 'string', 'max:170'],
            'cover' => [
                'nullable', 'file', 'mimes:'.implode(',', (array) config('fitsport.uploads.mimes', ['jpg', 'jpeg', 'png', 'webp'])),
                'max:'.(int) config('fitsport.uploads.max_kb', 8192),
                'dimensions:min_width=16,min_height=16,max_width=12000,max_height=12000',
            ],
            'remove_cover' => ['boolean'],
            'published_at' => ['nullable', 'date_format:'.self::DATE_FORMAT, 'required_if:status,scheduled'],
            'status' => ['required', Rule::enum(NewsStatus::class)],
            'is_demo' => ['boolean'],
            'is_indexable' => ['boolean'],
            'english_confirmed' => ['boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $errors = $validator->errors();
                $ignoreId = ($post = $this->route('post')) instanceof NewsPost ? $post->id : null;

                foreach (['sr', 'en'] as $locale) {
                    $slug = $this->input("slug.{$locale}");
                    if (is_string($slug) && $slug !== '' && ! $errors->has("slug.{$locale}") && NewsPost::slugTaken($locale, $slug, $ignoreId)) {
                        $errors->add("slug.{$locale}", 'Ovaj slug već koristi druga vest.');
                    }
                }

                if ($this->input('status') === NewsStatus::Scheduled->value && ! $errors->has('published_at')) {
                    $at = $this->publishedAtUtc();
                    if ($at === null || ! $at->isFuture()) {
                        $errors->add('published_at', 'Za zakazanu objavu izaberite datum i vreme u budućnosti.');
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title.sr' => 'naslov (SR)',
            'title.en' => 'naslov (EN)',
            'slug.sr' => 'slug (SR)',
            'slug.en' => 'slug (EN)',
            'excerpt.sr' => 'kratak opis (SR)',
            'excerpt.en' => 'kratak opis (EN)',
            'body.sr' => 'tekst (SR)',
            'body.en' => 'tekst (EN)',
            'seo_title.sr' => 'SEO naslov (SR)',
            'seo_title.en' => 'SEO naslov (EN)',
            'seo_description.sr' => 'SEO opis (SR)',
            'seo_description.en' => 'SEO opis (EN)',
            'cover' => 'naslovna slika',
            'published_at' => 'datum objave',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.sr.regex' => 'Slug sme da sadrži samo mala slova bez dijakritika, brojeve i crtice (npr. nova-grupa-joge).',
            'slug.en.regex' => 'Slug sme da sadrži samo mala slova, brojeve i crtice (npr. new-yoga-group).',
            'published_at.required_if' => 'Za zakazanu objavu izaberite datum i vreme.',
            'cover.mimes' => 'Dozvoljeni formati su JPG, PNG i WebP.',
            'cover.max' => 'Slika je veća od dozvoljenih '.intdiv((int) config('fitsport.uploads.max_kb', 8192), 1024).' MB.',
            'cover.dimensions' => 'Dimenzije slike nisu dozvoljene.',
        ];
    }

    public function publishedAtUtc(): ?CarbonImmutable
    {
        $value = $this->input('published_at');

        if (! is_string($value) || $value === '') {
            return null;
        }

        $parsed = CarbonImmutable::createFromFormat(self::DATE_FORMAT, $value, (string) config('fitsport.timezone', 'Europe/Belgrade'));

        return $parsed ? $parsed->utc() : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function attributesForModel(): array
    {
        // Both locales are always passed so a cleared English text is really removed.
        $translated = fn (string $field): array => TranslatedInput::normalize((array) ($this->validated($field) ?? []));

        return [
            'title' => $translated('title'),
            'slug' => $translated('slug'),
            'excerpt' => $translated('excerpt'),
            'body' => $translated('body'),
            'seo_title' => $translated('seo_title'),
            'seo_description' => $translated('seo_description'),
            'published_at' => $this->publishedAtUtc(),
            'is_demo' => $this->boolean('is_demo'),
            'is_indexable' => $this->boolean('is_indexable'),
        ];
    }
}
