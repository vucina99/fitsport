<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TranslationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OpeningHoursRequest;
use App\Models\Location;
use App\Models\OpeningHour;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/**
 * Saves all seven weekly rows of a location in one transaction.
 *
 * Opening hour notes have no translation state of their own, so a changed
 * note sends the parent location's English translation back to review.
 */
class OpeningHoursController extends Controller
{
    public function update(OpeningHoursRequest $request, Location $location, ActivityLogger $activity): RedirectResponse
    {
        $translationReset = DB::transaction(function () use ($request, $location, $activity) {
            $existing = $location->openingHours()->get()->keyBy('day_of_week');
            $sourceChanged = false;
            $englishChanged = false;

            foreach ($request->rows() as $row) {
                /** @var OpeningHour $hour */
                $hour = $existing->get($row['day_of_week']) ?? new OpeningHour([
                    'location_id' => $location->id,
                    'day_of_week' => $row['day_of_week'],
                ]);

                $old = $hour->exists ? $hour->getTranslations('note') : [];
                $sourceChanged = $sourceChanged || ($old['sr'] ?? '') !== $row['note']['sr'];
                $englishChanged = $englishChanged || ($old['en'] ?? '') !== $row['note']['en'];

                $hour->fill([
                    'is_closed' => $row['is_closed'],
                    'opens_at' => $row['opens_at'],
                    'closes_at' => $row['closes_at'],
                ]);
                $hour->setAttribute('note', $row['note']['sr'] === '' && $row['note']['en'] === '' ? null : $row['note']);
                $hour->save();
            }

            $newStatus = match (true) {
                $englishChanged => TranslationStatus::NeedsReview,
                $sourceChanged => TranslationStatus::NeedsTranslation,
                default => null,
            };

            if ($newStatus !== null && $location->isTranslationApproved()) {
                $location->forceFill([
                    'translation_status' => $newStatus,
                    'translation_reviewed_at' => null,
                    'translation_reviewed_by' => null,
                ])->save();
            }

            $activity->log('location.hours_updated', $location, 'Radno vreme: '.$location->slug, [
                'translation' => $newStatus?->value,
            ], $request->user());

            return $newStatus !== null;
        });

        $message = 'Radno vreme je sačuvano.';
        if ($translationReset) {
            $message .= ' Napomene u radnom vremenu su promenjene, pa engleski prevod lokacije čeka proveru.';
        }

        return redirect()->route('admin.locations.edit', $location)->with('success', $message);
    }
}
