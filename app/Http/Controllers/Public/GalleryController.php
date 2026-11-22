<?php

namespace App\Http\Controllers\Public;

use App\Enums\MediaCollection;
use App\Models\Media;
use App\Support\PublicContext;
use Illuminate\Http\Request;
use Inertia\Response;

class GalleryController extends PublicController
{
    public function __invoke(Request $request, PublicContext $context): Response
    {
        $locale = $this->locale();
        $page = $this->pageRecord('gallery');
        $visibleIds = array_column($context->locations($locale), 'id');

        // The filter lists only clubs that actually have photos in the gallery.
        $withPhotos = Media::query()->visibleToPublic()->inCollection(MediaCollection::Gallery)
            ->whereIn('location_id', $visibleIds)->distinct()->pluck('location_id')->all();
        $locations = array_values(array_filter(
            $context->locations($locale),
            fn (array $location) => in_array($location['id'], $withPhotos, true),
        ));
        $selected = collect($locations)->firstWhere('slug', $request->query('location'));

        $media = Media::query()->visibleToPublic()->inCollection(MediaCollection::Gallery)
            ->where(fn ($q) => $q->whereNull('location_id')->orWhereIn('location_id', $visibleIds))
            ->when($selected, fn ($q) => $q->where('location_id', $selected['id']))
            ->orderBy('sort_order')->orderByDesc('id')
            ->paginate(36)->withQueryString();

        // A page past the end is a soft 404, answer it as a real one.
        abort_if($media->currentPage() > 1 && $media->currentPage() > $media->lastPage(), 404);

        $seo = $this->pageSeo('gallery', $page, hasDemoContent: collect($media->items())->contains('is_demo', true) || $media->isEmpty());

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
            'items' => collect($media->items())->map(fn (Media $m) => $this->presenter->media($m, $locale))->all(),
            'pagination' => [
                'current' => $media->currentPage(),
                'last' => $media->lastPage(),
                'prev' => $media->previousPageUrl(),
                'next' => $media->nextPageUrl(),
            ],
        ]);
    }
}
