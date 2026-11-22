<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MediaCollection;
use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\MediaResource;
use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/**
 * GET admin/media/picker: paginated JSON list for the MediaPicker component.
 * Query: collection, location, q (alt text), page.
 */
class MediaPickerController extends Controller
{
    public function __invoke(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Media::class);

        $filters = $request->validate([
            'collection' => ['nullable', Rule::enum(MediaCollection::class)],
            'location' => ['nullable', 'integer', 'min:1'],
            'q' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $search = trim((string) ($filters['q'] ?? ''));

        $media = Media::query()
            ->when($filters['collection'] ?? null, fn ($q, $collection) => $q->where('collection', $collection))
            ->when($filters['location'] ?? null, fn ($q, $location) => $q->where('location_id', (int) $location))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('alt->sr', 'like', "%{$search}%")
                ->orWhere('alt->en', 'like', "%{$search}%")))
            ->latest('id')
            ->paginate(24)
            ->withQueryString();

        return MediaResource::collection($media);
    }
}
