<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Presenters\PublicPresenter;
use App\Models\Page;
use App\Services\ContentCache;
use App\Support\LocalizedRoutes;
use App\Support\Seo\SeoBuilder;
use App\Support\Seo\SeoData;
use Illuminate\Support\Facades\App;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Shared helpers for public pages: the CMS page record, SEO and rendering.
 */
abstract class PublicController extends Controller
{
    public function __construct(
        protected readonly PublicPresenter $presenter,
        protected readonly SeoBuilder $seo,
        protected readonly ContentCache $cache,
    ) {}

    protected function locale(): string
    {
        return App::getLocale();
    }

    /**
     * The CMS record for a static page. Drafts are only visible to admins.
     */
    protected function pageRecord(string $key): Page
    {
        $page = Page::query()->forKey($key)->first();

        abort_if($page === null, 404);
        abort_unless($page->isPublished() || auth()->user()?->canManageContent(), 404);

        return $page;
    }

    /**
     * Standard SEO for a static page record, honouring legal drafts and translation review.
     *
     * @param  array{sr?: array<string, mixed>, en?: array<string, mixed>}  $parameters
     */
    protected function pageSeo(string $key, Page $page, array $parameters = [], bool $hasDemoContent = false): SeoData
    {
        $locale = $this->locale();

        $seo = $this->seo->forPage(
            key: $key,
            locale: $locale,
            title: $page->getTranslation('seo_title', $locale) ?: $page->getTranslation('title', $locale),
            description: $page->getTranslation('seo_description', $locale) ?: (string) $page->getTranslation('lead', $locale),
            parameters: $parameters,
            indexable: $page->isIndexableNow() && ! $hasDemoContent,
            englishApproved: $page->isTranslationApproved(),
        );

        if ($key !== 'home') {
            $seo->addJsonLd($this->seo->breadcrumbs([
                [__('ui.nav.home'), route("{$locale}.home")],
                [$page->getTranslation('title', $locale), route("{$locale}.{$key}", $parameters[$locale] ?? [])],
            ]));
        }

        return $seo;
    }

    /**
     * Normalized absolute URL of a filtered/paged view: only the parameters that actually
     * changed the content, in a fixed order. Empty when the view equals the clean URL.
     *
     * @param  array<string, string|int|null>  $query
     */
    protected function variantUrl(string $key, array $query): ?string
    {
        $query = array_filter($query, fn ($value) => $value !== null && $value !== '');

        return $query === []
            ? null
            : LocalizedRoutes::url($key, $this->locale()).'?'.http_build_query($query);
    }

    /**
     * @param  array<string, mixed>  $props
     */
    protected function render(string $component, SeoData $seo, array $props = []): Response
    {
        return Inertia::render($component, [...$props, 'seo' => $seo->toArray()]);
    }
}
