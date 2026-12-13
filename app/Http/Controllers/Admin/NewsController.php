<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MediaCollection;
use App\Enums\NewsStatus;
use App\Enums\TranslationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\NewsRequest;
use App\Models\Media;
use App\Models\NewsPost;
use App\Services\ActivityLogger;
use App\Services\Admin\ContentEditor;
use App\Services\Admin\SaveResult;
use App\Services\Media\MediaUploadService;
use App\Support\LocalizedRoutes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * News posts: SR/EN text with per-locale slugs, a cover photo uploaded with
 * the post, draft/scheduled/published through ContentEditor (publishing needs
 * approved English).
 */
class NewsController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', NewsPost::class);

        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => in_array($request->query('status'), NewsStatus::values(), true) ? (string) $request->query('status') : '',
            'demo' => in_array($request->query('demo'), ['0', '1'], true) ? (string) $request->query('demo') : '',
            'translation' => in_array($request->query('translation'), TranslationStatus::values(), true) ? (string) $request->query('translation') : '',
        ];

        $posts = NewsPost::query()
            ->when($filters['q'] !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('title->sr', 'like', "%{$filters['q']}%")
                ->orWhere('title->en', 'like', "%{$filters['q']}%")
                ->orWhere('slug->sr', 'like', "%{$filters['q']}%")))
            ->when($filters['status'] !== '', fn ($q) => $q->where('status', $filters['status']))
            ->when($filters['demo'] !== '', fn ($q) => $q->where('is_demo', $filters['demo'] === '1'))
            ->when($filters['translation'] !== '', fn ($q) => $q->where('translation_status', $filters['translation']))
            ->orderByRaw('published_at is null desc')
            ->latestFirst()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (NewsPost $post) => [
                'id' => $post->id,
                'title' => $post->getTranslation('title', 'sr'),
                'slug' => $post->getTranslation('slug', 'sr', false),
                'status' => $post->status->value,
                'published_at' => $this->localDisplay($post),
                'is_live' => $post->isLive(),
                'is_demo' => $post->is_demo,
                'is_indexable' => $post->is_indexable,
                'translation' => $post->translation_status->value,
                'preview_url' => $this->previewUrl($post),
            ]);

        return Inertia::render('admin/news/Index', [
            'posts' => $posts,
            'filters' => $filters,
            'translationStatuses' => TranslationStatus::values(),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', NewsPost::class);

        return Inertia::render('admin/news/Form', ['post' => null, ...$this->formOptions()]);
    }

    public function store(NewsRequest $request, ContentEditor $editor, MediaUploadService $uploads): RedirectResponse
    {
        $result = $this->save($request, new NewsPost, $editor, $uploads);

        return redirect()->route('admin.news.edit', $result->model)->with($result->flashKey(), $result->flashMessage('Vest je sačuvana.'));
    }

    public function edit(NewsPost $post): Response
    {
        $this->authorize('update', $post);

        $post->loadMissing('cover');

        return Inertia::render('admin/news/Form', [
            'post' => [
                'id' => $post->id,
                'title' => $post->getTranslations('title'),
                'slug' => $post->getTranslations('slug'),
                'excerpt' => $post->getTranslations('excerpt'),
                'body' => $post->getTranslations('body'),
                'seo_title' => $post->getTranslations('seo_title'),
                'seo_description' => $post->getTranslations('seo_description'),
                'cover' => $post->cover ? $this->coverPreview($post->cover) : null,
                'published_at' => $post->published_at?->setTimezone($this->timezone())->format(NewsRequest::DATE_FORMAT),
                'status' => $post->status->value,
                'is_demo' => $post->is_demo,
                'is_indexable' => $post->is_indexable,
                'is_live' => $post->isLive(),
                'translation_status' => $post->translation_status->value,
                'preview_url' => $this->previewUrl($post),
            ],
            ...$this->formOptions(),
        ]);
    }

    public function update(NewsRequest $request, NewsPost $post, ContentEditor $editor, MediaUploadService $uploads): RedirectResponse
    {
        $result = $this->save($request, $post, $editor, $uploads);

        return back()->with($result->flashKey(), $result->flashMessage('Vest je sačuvana.'));
    }

    public function destroy(NewsPost $post, ActivityLogger $activity, MediaUploadService $uploads): RedirectResponse
    {
        $this->authorize('delete', $post);

        $activity->log('content.deleted', $post, 'NewsPost #'.$post->id);
        $cover = $post->cover;
        $post->delete();
        $this->deleteUnusedCover($cover, $uploads);

        return redirect()->route('admin.news.index')->with('success', 'Vest je obrisana.');
    }

    /**
     * Save through ContentEditor; a post published without a date gets "now".
     * A new cover replaces the old one, which is deleted when no other post uses it.
     * The cover is processed first, so a file the server cannot read stops the save
     * with an error on the cover field, and a failed save leaves no stray file.
     */
    private function save(NewsRequest $request, NewsPost $post, ContentEditor $editor, MediaUploadService $uploads): SaveResult
    {
        $previous = $post->cover;
        $attributes = $request->attributesForModel();
        $cover = $request->file('cover') ? $this->uploadCover($request, $attributes['title'], $uploads) : null;

        try {
            $result = DB::transaction(function () use ($request, $post, $editor, $attributes, $cover) {
                if (! $post->exists) {
                    $attributes['author_id'] = $request->user()->getKey();
                }

                $result = $editor->save($post, $attributes, $request->validated('status'), $request->boolean('english_confirmed'), $request->user());

                if ($post->status === NewsStatus::Published && $post->published_at === null) {
                    $post->forceFill(['published_at' => now()])->save();
                }

                if ($cover !== null) {
                    $post->forceFill(['cover_media_id' => $cover->id])->save();
                } elseif ($request->boolean('remove_cover')) {
                    $post->forceFill(['cover_media_id' => null])->save();
                }

                return $result;
            });
        } catch (Throwable $e) {
            if ($cover !== null) {
                $uploads->delete($cover);
            }

            throw $e;
        }

        if ($previous !== null && $previous->id !== $post->cover_media_id) {
            $this->deleteUnusedCover($previous, $uploads);
        }

        return $result;
    }

    /**
     * @param  array<string, string|null>  $title  the post title, which describes the photo for screen readers
     */
    private function uploadCover(NewsRequest $request, array $title, MediaUploadService $uploads): Media
    {
        try {
            return $uploads->upload($request->file('cover'), [
                'alt' => array_filter($title),
                'collection' => MediaCollection::News,
            ], $request->user());
        } catch (ValidationException $e) {
            // The upload service reports on "file"; the form shows errors next to the cover field.
            throw ValidationException::withMessages(['cover' => collect($e->errors())->flatten()->first()]);
        }
    }

    private function deleteUnusedCover(?Media $cover, MediaUploadService $uploads): void
    {
        if ($cover !== null && ! NewsPost::query()->where('cover_media_id', $cover->id)->exists()) {
            $uploads->delete($cover);
        }
    }

    private function previewUrl(NewsPost $post): ?string
    {
        $slug = $post->getTranslation('slug', 'sr', false);

        return filled($slug) ? LocalizedRoutes::url('news.show', 'sr', ['slug' => $slug]) : null;
    }

    private function localDisplay(NewsPost $post): ?string
    {
        return $post->published_at?->setTimezone($this->timezone())->format('d.m.Y. H:i');
    }

    private function timezone(): string
    {
        return (string) config('fitsport.timezone', 'Europe/Belgrade');
    }

    /**
     * @return array{url: string, alt: string}
     */
    private function coverPreview(Media $media): array
    {
        return ['url' => $media->variantUrl('sm'), 'alt' => (string) $media->getTranslation('alt', 'sr')];
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'providerConfigured' => config('fitsport.translation.provider') !== 'null'
                && filled(config('fitsport.translation.anthropic.api_key')),
            'timezone' => $this->timezone(),
        ];
    }
}
