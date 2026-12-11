<?php

namespace App\Http\Controllers\Public;

use App\Content\Page;
use App\Content\Pages;
use App\Http\Controllers\Controller;
use App\Http\Presenters\PublicPresenter;
use App\Support\LocalizedRoutes;
use App\Support\Seo\SeoBuilder;
use App\Support\Seo\SeoData;
use Illuminate\Support\Facades\App;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Shared helpers for public pages: the page copy, SEO and rendering.
 */
abstract class PublicController extends Controller
{
    public function __construct(
        protected readonly PublicPresenter $presenter,
        protected readonly SeoBuilder $seo,
        protected readonly Pages $pages,
    ) {}

    protected function locale(): string
    {
        return App::getLocale();
    }

    /** The copy of a page from resources/content/pages.php. */
    protected function pageRecord(string $key): Page
    {
        $page = $this->pages->find($key);

        abort_if($page === null, 404);

        return $page;
    }

    /**
     * Standard SEO for a page, honouring legal drafts and the English review switch.
     *
     * @param  array{sr?: array<string, mixed>, en?: array<string, mixed>}  $parameters
     */
    protected function pageSeo(string $key, Page $page, array $parameters = [], bool $hasDemoContent = false): SeoData
    {
        $locale = $this->locale();

        $seo = $this->seo->forPage(
            key: $key,
            locale: $locale,
            title: $page->text('seo_title', $locale) ?? $page->title($locale),
            description: $page->text('seo_description', $locale) ?? (string) $page->text('lead', $locale),
            parameters: $parameters,
            indexable: $page->isIndexable() && ! $hasDemoContent,
            englishApproved: (bool) config('seo.english_approved'),
        );

        if (! $page->indexable && ! $page->legalDraft) {
            $seo->excluded();
        }

        if ($key !== 'home') {
            $seo->addJsonLd($this->seo->breadcrumbs([
                [__('ui.nav.home'), route("{$locale}.home")],
                [$page->title($locale), route("{$locale}.{$key}", $parameters[$locale] ?? [])],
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
