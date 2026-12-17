<?php

namespace App\Http\Controllers\Public;

use App\Models\NewsPost;
use App\Support\LocalizedRoutes;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NewsController extends PublicController
{
    public function index(Request $request): Response
    {
        $locale = $this->locale();
        $page = $this->pageRecord('news');

        $posts = NewsPost::query()->visibleToPublic()->latestFirst()->with('cover')->paginate(9)->withQueryString();
        $items = collect($posts->items());

        // A page past the end is a soft 404, answer it as a real one.
        abort_if($posts->currentPage() > 1 && $posts->currentPage() > $posts->lastPage(), 404);

        // An empty or demo-only newsroom is not worth indexing.
        $seo = $this->pageSeo('news', $page, hasDemoContent: $items->contains('is_demo', true) || $items->isEmpty());

        // Page 2+ is its own noindex document (canonical to itself); posts marked for Google are in the sitemap.
        if ($posts->currentPage() > 1) {
            $seo->variant((string) $this->variantUrl('news', ['page' => $posts->currentPage()]));
        }

        return $this->render('public/News', $seo, [
            'page' => $this->presenter->page($page, $locale),
            'posts' => $items->map(fn (NewsPost $p) => $this->presenter->newsCard($p, $locale))->all(),
            'pagination' => [
                'current' => $posts->currentPage(),
                'last' => $posts->lastPage(),
                'prev' => $posts->previousPageUrl(),
                'next' => $posts->nextPageUrl(),
            ],
        ]);
    }

    public function show(string $slug): Response|\Symfony\Component\HttpFoundation\Response
    {
        $locale = $this->locale();

        $post = NewsPost::query()->whereLocalizedSlug($locale, $slug)->with('cover')->first();

        // The visitor may arrive with the other language's slug: send them to the right one.
        if ($post === null) {
            $other = LocalizedRoutes::otherLocale($locale);
            $match = NewsPost::query()->whereLocalizedSlug($other, $slug)->first();
            if ($match && ($localSlug = $match->getTranslation('slug', $locale, false))) {
                return redirect()->to(LocalizedRoutes::url('news.show', $locale, ['slug' => $localSlug]), 301);
            }
            abort(404);
        }

        $visible = NewsPost::query()->visibleToPublic()->whereKey($post->id)->exists();
        abort_unless($visible || auth()->user()?->canManageContent(), 404);

        $slugs = [
            'sr' => $post->getTranslation('slug', 'sr', false),
            'en' => $post->getTranslation('slug', 'en', false),
        ];
        $title = $post->getTranslation('title', $locale);
        // Drafts, previews and demos stay "noindex, nofollow"; a live post follows the editor's choice.
        $live = $visible && ! $post->is_demo && filled($slugs['sr']);

        $seo = $this->seo->forPage(
            key: 'news.show',
            locale: $locale,
            title: $post->getTranslation('seo_title', $locale) ?: $title,
            description: $post->getTranslation('seo_description', $locale) ?: (string) $post->getTranslation('excerpt', $locale),
            parameters: ['sr' => ['slug' => $slugs['sr']], 'en' => ['slug' => $slugs['en'] ?: $slugs['sr']]],
            indexable: $live,
            englishApproved: config('seo.english_approved') && $post->isTranslationApproved() && filled($slugs['en']),
        )->ogType('article');

        // The editor left "indeksiranje" off: the post stays readable, noindex with links followed.
        if ($live && ! $post->is_indexable) {
            $seo->excluded();
        }

        if ($post->cover) {
            $seo->ogImage($post->cover->variantUrl('lg'));
        }

        $seo->addJsonLd($this->seo->breadcrumbs([
            [__('ui.nav.home'), route("{$locale}.home")],
            [__('ui.nav.news'), route("{$locale}.news")],
            [$title, route("{$locale}.news.show", ['slug' => $slug])],
        ]));
        $seo->addJsonLd(array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'NewsArticle',
            'headline' => $title,
            'datePublished' => $post->published_at?->toIso8601String(),
            'dateModified' => $post->updated_at?->toIso8601String(),
            'image' => $post->cover ? [$post->cover->variantUrl('lg')] : null,
            // The gym writes the posts: the author is the organization, linked to the home page.
            'author' => ['@type' => 'Organization', 'name' => config('seo.site_name'), 'url' => url('/')],
            'publisher' => ['@type' => 'Organization', '@id' => $this->seo->organizationId(), 'name' => config('seo.site_name'), 'logo' => asset('img/logoes/02_logo_dvobojni.png')],
        ]));

        Inertia::share('alternates', [
            'sr' => $slugs['sr'] ? LocalizedRoutes::url('news.show', 'sr', ['slug' => $slugs['sr']], false) : LocalizedRoutes::url('news', 'sr', [], false),
            'en' => $slugs['en'] ? LocalizedRoutes::url('news.show', 'en', ['slug' => $slugs['en']], false) : LocalizedRoutes::url('news', 'en', [], false),
        ]);

        $more = NewsPost::query()->visibleToPublic()->latestFirst()->whereKeyNot($post->id)->with('cover')->limit(5)->get();

        return $this->render('public/NewsShow', $seo, [
            'post' => [
                ...$this->presenter->newsCard($post, $locale),
                'body' => $post->getTranslation('body', $locale),
            ],
            'more' => $more->map(fn (NewsPost $p) => $this->presenter->newsCard($p, $locale))->all(),
        ]);
    }
}
