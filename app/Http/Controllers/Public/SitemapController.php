<?php

namespace App\Http\Controllers\Public;

use App\Enums\MediaCollection;
use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Media;
use App\Models\NewsPost;
use App\Models\Page;
use App\Models\Partner;
use App\Services\ContentCache;
use App\Support\LocalizedRoutes;
use Illuminate\Http\Response;

/**
 * XML sitemap with approved, indexable URLs only (plus hreflang annotations),
 * and robots.txt that follows the global indexing switch.
 */
class SitemapController extends Controller
{
    public function __construct(private readonly ContentCache $cache) {}

    public function sitemap(): Response
    {
        $xml = $this->cache->remember('sitemap.xml', fn () => $this->build());

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $lines = ['User-agent: *'];

        if (config('seo.allow_indexing')) {
            $lines[] = 'Disallow: /admin';
            $lines[] = '';
            $lines[] = 'Sitemap: '.route('sitemap');
        } else {
            // Staging and local environments stay out of search engines entirely.
            $lines[] = 'Disallow: /';
        }

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /**
     * @return list<array{sr: string, en: ?string, lastmod: ?string}>
     */
    public function entries(): array
    {
        if (! config('seo.allow_indexing')) {
            return [];
        }

        $entries = [];

        $pages = Page::query()->whereIn('key', LocalizedRoutes::STATIC_PAGE_KEYS)->get();
        $empty = $this->emptyListings();
        foreach ($pages as $page) {
            if (! $page->isIndexableNow() || in_array($page->key, $empty, true)) {
                continue;
            }
            $entries[] = [
                'sr' => LocalizedRoutes::url($page->key, 'sr'),
                'en' => $page->isTranslationApproved() ? LocalizedRoutes::url($page->key, 'en') : null,
                'lastmod' => $page->updated_at?->toDateString(),
            ];
        }

        foreach (Location::query()->indexable()->ordered()->get() as $location) {
            $parameters = ['location' => $location->slug];
            $entries[] = [
                'sr' => LocalizedRoutes::url('locations.show', 'sr', $parameters),
                'en' => $location->isTranslationApproved() ? LocalizedRoutes::url('locations.show', 'en', $parameters) : null,
                'lastmod' => $location->updated_at?->toDateString(),
            ];
        }

        $posts = NewsPost::query()->published()->where('is_demo', false)->latestFirst()->get();
        foreach ($posts as $post) {
            $sr = $post->getTranslation('slug', 'sr', false);
            $en = $post->getTranslation('slug', 'en', false);
            if (! $sr) {
                continue;
            }
            $entries[] = [
                'sr' => LocalizedRoutes::url('news.show', 'sr', ['slug' => $sr]),
                'en' => $post->isTranslationApproved() && $en ? LocalizedRoutes::url('news.show', 'en', ['slug' => $en]) : null,
                'lastmod' => $post->updated_at?->toDateString(),
            ];
        }

        return $entries;
    }

    /**
     * Listing pages with nothing real on them yet (same rule as their noindex in the controllers).
     *
     * @return list<string>
     */
    private function emptyListings(): array
    {
        $empty = [];
        if (! NewsPost::query()->published()->where('is_demo', false)->exists()) {
            $empty[] = 'news';
        }
        if (! Partner::query()->published()->where('is_demo', false)->exists()) {
            $empty[] = 'partners';
        }
        if (! Media::query()->inCollection(MediaCollection::Gallery)->where('is_demo', false)->exists()) {
            $empty[] = 'gallery';
        }

        return $empty;
    }

    private function build(): string
    {
        $out = ['<?xml version="1.0" encoding="UTF-8"?>'];
        $out[] = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">';

        foreach ($this->entries() as $entry) {
            foreach (['sr' => $entry['sr'], 'en' => $entry['en']] as $locale => $loc) {
                if ($loc === null) {
                    continue;
                }
                $out[] = '  <url>';
                $out[] = '    <loc>'.e($loc).'</loc>';
                if ($entry['lastmod']) {
                    $out[] = '    <lastmod>'.$entry['lastmod'].'</lastmod>';
                }
                if ($entry['en'] !== null) {
                    $out[] = '    <xhtml:link rel="alternate" hreflang="'.config('seo.hreflang.sr').'" href="'.e($entry['sr']).'"/>';
                    $out[] = '    <xhtml:link rel="alternate" hreflang="'.config('seo.hreflang.en').'" href="'.e($entry['en']).'"/>';
                    $out[] = '    <xhtml:link rel="alternate" hreflang="x-default" href="'.e($entry['sr']).'"/>';
                }
                $out[] = '  </url>';
            }
        }

        $out[] = '</urlset>';

        return implode("\n", $out)."\n";
    }
}
