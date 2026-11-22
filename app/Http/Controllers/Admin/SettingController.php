<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingsRequest;
use App\Models\Setting;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Site-wide settings. Only values marked as verified are used in structured data.
 */
class SettingController extends Controller
{
    /** @var array<string, array{label: string, help: string}> */
    private const META = [
        'site_name' => ['label' => 'Naziv sajta', 'help' => 'Prikazuje se u naslovu stranica i zaglavlju.'],
        'contact_phone' => ['label' => 'Glavni telefon', 'help' => 'Npr. +381 13 123 456. Ako je prazno, koristi se telefon lokacije.'],
        'contact_email' => ['label' => 'Glavna e-adresa', 'help' => 'Javna adresa za kontakt.'],
        'social_instagram' => ['label' => 'Instagram profil', 'help' => 'Puna adresa, npr. https://www.instagram.com/...'],
        'social_facebook' => ['label' => 'Facebook stranica', 'help' => 'Puna adresa, npr. https://www.facebook.com/...'],
        'social_tiktok' => ['label' => 'TikTok profil', 'help' => 'Puna adresa, npr. https://www.tiktok.com/@nalog'],
        'analytics_id' => ['label' => 'Google Analytics ID', 'help' => 'Oblik G-XXXXXXX. Merenje se uključuje tek uz pristanak posetioca na kolačiće. U GA4 isključite opciju "Page changes based on browser history events" (Enhanced measurement), jer sajt sam beleži prelaze između stranica.'],
        'meta_pixel_id' => ['label' => 'Meta Pixel ID', 'help' => 'Samo cifre, nalazi se u Meta Events Manageru. Pixel se učitava tek kada posetilac prihvati marketinške kolačiće.'],
    ];

    public function edit(): Response
    {
        $this->authorize('viewAny', Setting::class);

        $stored = Setting::query()->whereIn('key', array_values(SettingsRequest::FIELDS))->get()->keyBy('key');

        $fields = collect(SettingsRequest::FIELDS)->map(function (string $key, string $field) use ($stored) {
            /** @var Setting|null $setting */
            $setting = $stored->get($key);
            $value = $setting?->value;

            return [
                'field' => $field,
                'key' => $key,
                'label' => self::META[$field]['label'],
                'help' => self::META[$field]['help'],
                'value' => is_scalar($value) ? (string) $value : '',
                'is_verified' => (bool) $setting?->is_verified,
                'note' => $setting?->note,
                'updated_at' => $setting?->updated_at?->setTimezone((string) config('fitsport.timezone'))->format('d.m.Y. H:i'),
            ];
        })->values();

        return Inertia::render('admin/settings/Edit', ['fields' => $fields]);
    }

    public function update(SettingsRequest $request, ActivityLogger $activity): RedirectResponse
    {
        $changed = DB::transaction(function () use ($request, $activity) {
            $changed = [];

            foreach ($request->settings() as $key => $row) {
                $setting = Setting::query()->firstOrNew(['key' => $key]);
                $setting->value = $row['value'];
                $setting->is_verified = $row['verified'];

                if ($setting->isDirty()) {
                    $changed[] = $key;
                    $setting->save();
                }
            }

            if ($changed !== []) {
                $activity->log('settings.updated', null, 'Podešavanja sajta', ['keys' => $changed], $request->user());
            }

            return $changed;
        });

        return redirect()->route('admin.settings.edit')
            ->with('success', $changed === [] ? 'Nema promena.' : 'Podešavanja su sačuvana.');
    }
}
