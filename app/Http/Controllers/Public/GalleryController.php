<?php

namespace App\Http\Controllers\Public;

use App\Content\Gallery;
use App\Content\Photo;
use App\Support\PublicContext;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Inertia\Response;

class GalleryController extends PublicController
{
    private const PER_PAGE = 36;

    public function __invoke(Request $request, PublicContext $context, Gallery $gallery): Response
    {
        $locale = $this->locale();
        $page = $this->pageRecord('gallery');
        $locations = $context->locations($locale);
        $selected = collect($locations)->firstWhere('slug', $request->query('location'));

        // One club after another, each in its own photo order, so two clubs never mix.
        $photos = $gallery->photos($selected['slug'] ?? null);
        $current = Paginator::resolveCurrentPage();
        $media = (new LengthAwarePaginator(
            array_slice($photos, ($current - 1) * self::PER_PAGE, self::PER_PAGE),
            count($photos),
            self::PER_PAGE,
            $current,
            ['path' => $request->url(), 'pageName' => 'page'],
        ))->withQueryString();

        // A page past the end is a soft 404, answer it as a real one.
        abort_if($media->currentPage() > 1 && $media->currentPage() > $media->lastPage(), 404);

        $seo = $this->pageSeo('gallery', $page, hasDemoContent: $media->isEmpty());

        // One club's photos or page 2+ is its own noindex document, canonical to itself.
        $variant = $this->variantUrl('gallery', [
            'location' => $selected['slug'] ?? null,
            'page' => $media->currentPage() > 1 ? $media->currentPage() : null,
        ]);
        if ($variant !== null) {
            $seo->variant($variant);
        }

        return $this->render('public/Gallery', $seo, [
            'page' => $this->presenter->page($page, $locale),
            'locations' => $locations,
            'selected' => $selected['slug'] ?? null,
            'items' => array_map(fn (Photo $photo) => $this->presenter->photo($photo, $locale), $media->items()),
            'pagination' => [
                'current' => $media->currentPage(),
                'last' => $media->lastPage(),
                'prev' => $media->previousPageUrl(),
                'next' => $media->nextPageUrl(),
            ],
        ]);
    }
}
