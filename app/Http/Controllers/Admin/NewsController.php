<?php

namespace App\Http\Controllers\Admin;

use App\Enums\NewsStatus;
use App\Enums\TranslationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\NewsRequest;
use App\Models\Media;
use App\Models\NewsPost;
use App\Services\ActivityLogger;
use App\Services\Admin\ContentEditor;
use App\Services\Admin\SaveResult;
use App\Support\LocalizedRoutes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * News posts: SR/EN text with per-locale slugs, cover from the media library,
 * draft/scheduled/published through ContentEditor (publishing needs approved English).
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

    public function store(NewsRequest $request, ContentEditor $editor): RedirectResponse
    {
        $result = $this->save($request, new NewsPost, $editor);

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
                'cover_media_id' => $post->cover_media_id,
                'cover' => $post->cover ? $this->coverPreview($post->cover) : null,
                'published_at' => $post->published_at?->setTimezone($this->timezone())->format(NewsRequest::DATE_FORMAT),
                'status' => $post->status->value,
                'is_demo' => $post->is_demo,
                'is_live' => $post->isLive(),
                'translation_status' => $post->translation_status->value,
                'preview_url' => $this->previewUrl($post),
            ],
            ...$this->formOptions(),
        ]);
    }

    public function update(NewsRequest $request, NewsPost $post, ContentEditor $editor): RedirectResponse
    {
        $result = $this->save($request, $post, $editor);

        return back()->with($result->flashKey(), $result->flashMessage('Vest je sačuvana.'));
    }

    public function destroy(NewsPost $post, ActivityLogger $activity): RedirectResponse
    {
        $this->authorize('delete', $post);

        $activity->log('content.deleted', $post, 'NewsPost #'.$post->id);
        $post->delete();

        return redirect()->route('admin.news.index')->with('success', 'Vest je obrisana.');
    }

    /**
     * Save through ContentEditor; a post published without a date gets "now".
     */
    private function save(NewsRequest $request, NewsPost $post, ContentEditor $editor): SaveResult
    {
        return DB::transaction(function () use ($request, $post, $editor) {
            $attributes = $request->attributesForModel();

            if (! $post->exists) {
                $attributes['author_id'] = $request->user()->getKey();
            }

            $result = $editor->save($post, $attributes, $request->validated('status'), $request->boolean('english_confirmed'), $request->user());

            if ($post->status === NewsStatus::Published && $post->published_at === null) {
                $post->forceFill(['published_at' => now()])->save();
            }

            return $result;
        });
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
     * @return array{id: int, url: string, alt: string}
     */
    private function coverPreview(Media $media): array
    {
        return ['id' => $media->id, 'url' => $media->variantUrl('sm'), 'alt' => (string) $media->getTranslation('alt', 'sr')];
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
