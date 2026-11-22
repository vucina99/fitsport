<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MediaCollection;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MediaUpdateRequest;
use App\Http\Requests\Admin\MediaUploadRequest;
use App\Http\Resources\Admin\MediaResource;
use App\Models\Location;
use App\Models\Media;
use App\Services\ActivityLogger;
use App\Services\Media\MediaUploadService;
use App\Services\Media\MediaUsage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Media library: grid with filters, multi upload (re-encoded through
 * MediaUploadService), metadata editing and deletion that is blocked while
 * the image is still referenced elsewhere.
 */
class MediaController extends Controller
{
    public function index(Request $request, MediaUsage $usage): Response
    {
        $this->authorize('viewAny', Media::class);

        $filters = [
            'collection' => in_array($request->query('collection'), MediaCollection::values(), true) ? (string) $request->query('collection') : '',
            'location' => ctype_digit((string) $request->query('location')) ? (string) $request->query('location') : '',
            'demo' => in_array($request->query('demo'), ['0', '1'], true) ? (string) $request->query('demo') : '',
        ];

        $media = Media::query()
            ->with(['location:id,name', 'uploader:id,name'])
            ->when($filters['collection'] !== '', fn ($q) => $q->where('collection', $filters['collection']))
            ->when($filters['location'] !== '', fn ($q) => $q->where('location_id', (int) $filters['location']))
            ->when($filters['demo'] !== '', fn ($q) => $q->where('is_demo', $filters['demo'] === '1'))
            ->latest('id')
            ->paginate(24)
            ->withQueryString();

        $usages = $usage->forIds($media->getCollection()->modelKeys());

        $media->through(fn (Media $item) => [
            ...(new MediaResource($item))->resolve($request),
            'caption' => [
                'sr' => $item->getTranslation('caption', 'sr', false) ?: null,
                'en' => $item->getTranslation('caption', 'en', false) ?: null,
            ],
            'credit' => $item->credit,
            'license' => $item->license,
            'source_url' => $item->source_url,
            'sort_order' => $item->sort_order,
            'mime' => $item->mime,
            'size_kb' => (int) ceil($item->size / 1024),
            'location_name' => $item->location?->getTranslation('name', 'sr'),
            'uploaded_by' => $item->uploader?->name,
            'created_at' => $item->created_at?->setTimezone((string) config('fitsport.timezone'))->format('d.m.Y. H:i'),
            'used_in' => $usages[$item->id] ?? [],
        ]);

        return Inertia::render('admin/media/Index', [
            'media' => $media,
            'filters' => $filters,
            ...$this->options(),
        ]);
    }

    public function store(MediaUploadRequest $request, MediaUploadService $uploader, ActivityLogger $activity): RedirectResponse|JsonResponse
    {
        $attributes = $request->sharedAttributes();
        $uploaded = [];

        /** @var list<UploadedFile> $files */
        $files = $request->file('files', []);

        foreach ($files as $index => $file) {
            try {
                $uploaded[] = $uploader->upload($file, $attributes, $request->user());
            } catch (ValidationException $e) {
                // All or nothing: remove what this request already stored.
                foreach ($uploaded as $media) {
                    $uploader->delete($media);
                }

                throw ValidationException::withMessages(["files.{$index}" => collect($e->errors())->flatten()->first() ?: 'Slika nije mogla da se obradi.']);
            }
        }

        $activity->log('media.uploaded', null, 'Otpremljeno slika: '.count($uploaded), [
            'ids' => array_map(fn (Media $m) => $m->id, $uploaded),
            'collection' => $attributes['collection'],
        ], $request->user());

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return MediaResource::collection($uploaded)->response()->setStatusCode(201);
        }

        return back()->with('success', count($uploaded) === 1 ? 'Slika je otpremljena.' : 'Otpremljeno slika: '.count($uploaded).'.');
    }

    public function update(MediaUpdateRequest $request, Media $media, ActivityLogger $activity): RedirectResponse
    {
        $media->update($request->attributesForModel());
        $activity->log('media.updated', $media, 'Media #'.$media->id, ['collection' => $media->collection->value], $request->user());

        return back()->with('success', 'Podaci o slici su sačuvani.');
    }

    public function destroy(Media $media, MediaUploadService $uploader, MediaUsage $usage, ActivityLogger $activity): RedirectResponse
    {
        $this->authorize('delete', $media);

        $usedIn = $usage->for($media);
        if ($usedIn !== []) {
            return back()->with('error', 'Slika se koristi ('.implode('; ', $usedIn).'). Prvo je uklonite iz tih zapisa, pa je onda obrišite.');
        }

        $activity->log('media.deleted', $media, 'Media #'.$media->id, ['collection' => $media->collection->value]);
        $uploader->delete($media);

        return back()->with('success', 'Slika i sve njene verzije su obrisane.');
    }

    /**
     * @return array<string, mixed>
     */
    private function options(): array
    {
        return [
            'collections' => array_map(fn (MediaCollection $c) => ['value' => $c->value, 'label' => $c->label()], MediaCollection::cases()),
            'locations' => Location::query()->ordered()->get(['id', 'name'])
                ->map(fn (Location $l) => ['id' => $l->id, 'name' => $l->getTranslation('name', 'sr')])->all(),
            'maxKb' => (int) config('fitsport.uploads.max_kb', 8192),
            'maxFiles' => MediaUploadRequest::MAX_FILES,
        ];
    }
}
