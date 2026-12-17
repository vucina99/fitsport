<?php

namespace App\Http\Controllers\Public;

use App\Content\Clubs;
use App\Content\Gallery;
use App\Content\Pages;
use App\Http\Controllers\Controller;
use App\Models\NewsPost;
use App\Support\LocalizedRoutes;
use Illuminate\Http\Response;

/**
 * XML sitemap with indexable URLs only (plus hreflang annotations), and
 * robots.txt that follows the global indexing switch.
 */
class SitemapController extends Controller
{
    public function __construct(
        private readonly Pages $pages,
        private readonly Clubs $clubs,
        private readonly Gallery $gallery,
    ) {}

    public function sitemap(): Response
    {
        // Built per request: a few arrays and one news query, never stale after a deploy.
        return response($this->build(), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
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

        $english = (bool) config('seo.english_approved');
        $empty = $this->emptyListings();
        $entries = [];

        // Pages and clubs live in code: their date is set by hand in config/seo.php.
        $contentUpdatedAt = config('seo.content_updated_at');

        foreach (LocalizedRoutes::STATIC_PAGE_KEYS as $key) {
            $page = $this->pages->find($key);
            if ($page === null || ! $page->isIndexable() || in_array($key, $empty, true)) {
                continue;
            }
            $entries[] = [
                'sr' => LocalizedRoutes::url($key, 'sr'),
                'en' => $english ? LocalizedRoutes::url($key, 'en') : null,
                'lastmod' => $contentUpdatedAt,
            ];
        }

        foreach ($this->clubs->all() as $club) {
            if (! $club->isIndexable()) {
                continue;
            }
            $parameters = ['location' => $club->slug];
            $entries[] = [
                'sr' => LocalizedRoutes::url('locations.show', 'sr', $parameters),
                'en' => $english ? LocalizedRoutes::url('locations.show', 'en', $parameters) : null,
                'lastmod' => $contentUpdatedAt,
            ];
        }

        $posts = NewsPost::query()->published()->where('is_demo', false)->indexable()->latestFirst()->get();
        foreach ($posts as $post) {
            $sr = $post->getTranslation('slug', 'sr', false);
            $en = $post->getTranslation('slug', 'en', false);
            if (! $sr) {
                continue;
            }
            $entries[] = [
                'sr' => LocalizedRoutes::url('news.show', 'sr', ['slug' => $sr]),
                'en' => $english && $post->isTranslationApproved() && $en ? LocalizedRoutes::url('news.show', 'en', ['slug' => $en]) : null,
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
        if ($this->pages->partners() === []) {
            $empty[] = 'partners';
        }
        if ($this->gallery->photos() === []) {
            $empty[] = 'gallery';
        }

        return $empty;
    }

    private function build(): string
    {
        $out = ['<?xml version="1.0" encoding="UTF-8"?>'];
        $out[] = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">';

        foreach ($this->entries() as $entry) {
            foreach (['sr' => $entry['sr'], 'en' => $entry['en']] as $loc) {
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
