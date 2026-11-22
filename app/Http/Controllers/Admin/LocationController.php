<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LocationRequest;
use App\Models\Location;
use App\Services\ActivityLogger;
use App\Services\Admin\ContentEditor;
use App\Services\Locations\LocationReadiness;
use App\Services\Translation\TranslationWorkflow;
use App\Support\LocalizedRoutes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Location CMS: copy, contact data and SEO. Opening hours, verification and
 * the demo checklist are separate concerns (OpeningHoursController,
 * LocationVerificationController, LocationReadiness).
 */
class LocationController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', Location::class);

        $locations = Location::query()
            ->withCount(['pricePlans', 'classSessions'])
            ->ordered()
            ->get()
            ->map(fn (Location $location) => [
                'id' => $location->id,
                'slug' => $location->slug,
                'name' => $location->getTranslation('name', 'sr'),
                'city' => $location->city,
                'status' => $location->status->value,
                'translation' => $location->translation_status->value,
                'is_demo' => $location->is_demo,
                'is_verified' => $location->is_verified,
                'is_indexable' => $location->isIndexable(),
                'preview_url' => $this->previewUrl($location),
            ]);

        return Inertia::render('admin/locations/Index', ['locations' => $locations]);
    }

    public function create(): Response
    {
        $this->authorize('create', Location::class);

        return Inertia::render('admin/locations/Form', [
            'location' => null,
            'hours' => LocationReadiness::emptyHours(),
            'checklist' => [],
            'accents' => Location::ACCENTS,
        ]);
    }

    public function store(LocationRequest $request, ContentEditor $editor): RedirectResponse
    {
        $result = $editor->save(new Location, $request->attributesForModel(), $request->validated('status'), $request->boolean('english_confirmed'), $request->user());

        return redirect()
            ->route('admin.locations.edit', $result->model)
            ->with($result->flashKey(), $result->flashMessage('Lokacija je sačuvana. Unesite radno vreme.'));
    }

    public function edit(Location $location, LocationReadiness $readiness): Response
    {
        $this->authorize('update', $location);

        $location->load(['openingHours', 'verifier:id,name']);

        return Inertia::render('admin/locations/Form', [
            'location' => [
                'id' => $location->id,
                'slug' => $location->slug,
                'accent' => $location->accent,
                'sort_order' => $location->sort_order,
                'name' => $location->getTranslations('name'),
                'tagline' => $location->getTranslations('tagline'),
                'intro' => $location->getTranslations('intro'),
                'story' => $location->getTranslations('story'),
                'highlights' => $this->listTranslations($location, 'highlights'),
                'amenities' => $this->listTranslations($location, 'amenities'),
                'address_line' => $location->address_line,
                'city' => $location->city,
                'postal_code' => $location->postal_code,
                'phone' => $location->phone,
                'email' => $location->email,
                'map_url' => $location->map_url,
                'latitude' => $location->latitude,
                'longitude' => $location->longitude,
                'seo_title' => $location->getTranslations('seo_title'),
                'seo_description' => $location->getTranslations('seo_description'),
                'status' => $location->status->value,
                'is_demo' => $location->is_demo,
                'is_verified' => $location->is_verified,
                'is_indexable' => $location->is_indexable,
                'verified_at' => $location->verified_at?->setTimezone((string) config('fitsport.timezone'))->format('d.m.Y. H:i'),
                'verified_by' => $location->verifier?->name,
                'verification_note' => $location->getAttribute('verification_note'),
                'translation_status' => $location->translation_status->value,
                'preview_url' => $this->previewUrl($location),
            ],
            'hours' => $readiness->hours($location),
            'checklist' => $readiness->checklist($location),
            'accents' => Location::ACCENTS,
        ]);
    }

    public function update(LocationRequest $request, Location $location, ContentEditor $editor, TranslationWorkflow $workflow): RedirectResponse
    {
        $result = DB::transaction(function () use ($request, $location, $editor) {

            return $editor->save($location, $request->attributesForModel(), $request->validated('status'), $request->boolean('english_confirmed'), $request->user());
        });

        // The slug may have changed, so redirect to the canonical edit URL.
        return redirect()
            ->route('admin.locations.edit', $result->model)
            ->with($result->flashKey(), $result->flashMessage('Lokacija je sačuvana.'));
    }

    /**
     * Only demo locations may be deleted, and only when no real (non-demo)
     * prices or sessions would be removed with them (FKs cascade).
     */
    public function destroy(Request $request, Location $location, ActivityLogger $activity): RedirectResponse
    {
        $this->authorize('delete', $location);

        abort_unless($location->is_demo, 403, 'Brisanje je dozvoljeno samo za demo lokacije.');

        $request->validate(['confirmed' => ['accepted']], ['confirmed.accepted' => 'Potvrdite brisanje demo lokacije.']);

        $realPrices = $location->pricePlans()->where('is_demo', false)->count();
        $realSessions = $location->classSessions()->where('is_demo', false)->count();

        if ($realPrices > 0 || $realSessions > 0) {
            return back()->with('error', "Lokacija ima stvarne cene ({$realPrices}) ili termine ({$realSessions}). Premestite ili obrišite ih pre brisanja lokacije.");
        }

        DB::transaction(function () use ($location, $activity) {
            $activity->log('location.deleted', $location, 'Obrisana demo lokacija '.$location->slug);
            $location->delete();
        });

        return redirect()->route('admin.locations.index')->with('success', 'Demo lokacija je obrisana.');
    }

    /**
     * @return array{sr: list<mixed>, en: list<mixed>}
     */
    private function listTranslations(Location $location, string $field): array
    {
        return [
            'sr' => array_values((array) ($location->getTranslation($field, 'sr', false) ?: [])),
            'en' => array_values((array) ($location->getTranslation($field, 'en', false) ?: [])),
        ];
    }

    private function previewUrl(Location $location): ?string
    {
        return Route::has(LocalizedRoutes::routeName('locations.show', 'sr'))
            ? LocalizedRoutes::url('locations.show', 'sr', ['location' => $location->slug])
            : null;
    }
}
