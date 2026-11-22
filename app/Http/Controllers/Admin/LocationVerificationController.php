<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LocationVerificationRequest;
use App\Models\Location;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Owner verification of a location (address, phone, hours, prices).
 * Only verified, non-demo locations may be published, indexed or used in JSON-LD.
 */
class LocationVerificationController extends Controller
{
    public function store(LocationVerificationRequest $request, Location $location, ActivityLogger $activity): RedirectResponse
    {
        DB::transaction(function () use ($request, $location, $activity) {
            $location->forceFill([
                'is_verified' => true,
                'verified_at' => now(),
                'verified_by' => $request->user()->id,
                'verification_note' => trim((string) $request->validated('note')),
            ])->save();

            $activity->log('location.verified', $location, 'Lokacija verifikovana: '.$location->slug, [], $request->user());
        });

        return redirect()->route('admin.locations.edit', $location)
            ->with('success', 'Lokacija je verifikovana. Sada je možete objaviti i dozvoliti indeksiranje.');
    }

    /**
     * Revoking verification also removes indexing and takes the page offline,
     * because PublishGuard only allows published locations that are verified.
     */
    public function destroy(Request $request, Location $location, ActivityLogger $activity): RedirectResponse
    {
        $this->authorize('update', $location);

        DB::transaction(function () use ($request, $location, $activity) {
            $wasPublished = $location->status === ContentStatus::Published;

            $location->forceFill([
                'is_verified' => false,
                'verified_at' => null,
                'verified_by' => null,
                'is_indexable' => false,
                'status' => ContentStatus::Draft,
            ])->save();

            $activity->log('location.unverified', $location, 'Verifikacija poništena: '.$location->slug, [
                'was_published' => $wasPublished,
            ], $request->user());
        });

        return redirect()->route('admin.locations.edit', $location)
            ->with('success', 'Verifikacija je poništena. Lokacija je vraćena u nacrt i isključena iz indeksiranja.');
    }
}
