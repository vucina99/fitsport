<?php

namespace App\Services\Locations;

use App\Enums\TranslationStatus;
use App\Models\Location;
use App\Models\OpeningHour;
use Illuminate\Support\Facades\Route;

/**
 * What still blocks a location from being presented as real: the admin
 * checklist panel ("what is still placeholder") and the 7-day hours editor rows.
 */
class LocationReadiness
{
    public const DAY_LABELS = [
        1 => 'Ponedeljak', 2 => 'Utorak', 3 => 'Sreda', 4 => 'Četvrtak', 5 => 'Petak', 6 => 'Subota', 7 => 'Nedelja',
    ];

    /**
     * @return list<array{key: string, label: string, ok: bool, detail: string, link: ?string}>
     */
    public function checklist(Location $location): array
    {
        $demoPrices = $location->pricePlans()->where('is_demo', true)->count();
        $unconfirmedPrices = $location->pricePlans()->where('needs_confirmation', true)->count();
        $demoSessions = $location->classSessions()->where('is_demo', true)->count();
        $demoMedia = $location->media()->where('is_demo', true)->count()
            + ($location->heroMedia()->where('is_demo', true)->exists() ? 1 : 0);
        $hoursCount = $location->openingHours()->count();
        $translation = $location->translation_status ?? TranslationStatus::NeedsTranslation;

        return [
            $this->item('demo', 'Oznaka demo uklonjena', ! $location->is_demo,
                $location->is_demo ? 'Lokacija je označena kao demo i prikazuje se samo kao pregled.' : 'Lokacija nije demo.', '#identitet'),
            $this->item('phone', 'Telefon unet', filled($location->phone),
                filled($location->phone) ? (string) $location->phone : 'Nema broja telefona.', '#kontakt'),
            $this->item('address', 'Adresa potvrđena od vlasnika', $location->is_verified,
                $location->is_verified ? 'Verifikovano.' : 'Adresa, telefon, radno vreme i cene još nisu potvrđeni.', '#verifikacija'),
            $this->item('hours', 'Radno vreme za svih 7 dana', $hoursCount === 7,
                $hoursCount === 7 ? 'Uneto.' : "Uneto dana: {$hoursCount} od 7.", '#radno-vreme'),
            $this->item('prices', 'Bez demo cena', $demoPrices === 0 && $unconfirmedPrices === 0,
                "Demo cena: {$demoPrices}, cena koje čekaju potvrdu: {$unconfirmedPrices}.",
                $this->adminLink('admin.prices.index', ['location' => $location->id])),
            $this->item('sessions', 'Bez demo termina', $demoSessions === 0,
                "Demo termina u rasporedu: {$demoSessions}.",
                $this->adminLink('admin.sessions.index', ['location' => $location->id])),
            $this->item('media', 'Bez demo fotografija', $demoMedia === 0,
                "Demo fotografija: {$demoMedia}.",
                $this->adminLink('admin.media.index', ['location' => $location->id])),
            $this->item('translation', 'Engleski prevod odobren', $translation === TranslationStatus::Approved,
                'Stanje prevoda: '.$translation->label().'.', '#prevod'),
        ];
    }

    /**
     * Seven rows for the hours editor, filled with stored values where present.
     *
     * @return list<array{day_of_week: int, label: string, is_closed: bool, opens_at: ?string, closes_at: ?string, note: array{sr: string, en: string}}>
     */
    public function hours(Location $location): array
    {
        $stored = $location->openingHours->keyBy('day_of_week');

        return array_map(function (int $day) use ($stored) {
            /** @var OpeningHour|null $hour */
            $hour = $stored->get($day);

            return [
                'day_of_week' => $day,
                'label' => self::DAY_LABELS[$day],
                'is_closed' => (bool) $hour?->is_closed,
                'opens_at' => $hour?->opensAtShort(),
                'closes_at' => $hour?->closesAtShort(),
                'note' => [
                    'sr' => (string) ($hour?->getTranslation('note', 'sr', false) ?? ''),
                    'en' => (string) ($hour?->getTranslation('note', 'en', false) ?? ''),
                ],
            ];
        }, array_keys(self::DAY_LABELS));
    }

    /**
     * @return list<array{day_of_week: int, label: string, is_closed: bool, opens_at: ?string, closes_at: ?string, note: array{sr: string, en: string}}>
     */
    public static function emptyHours(): array
    {
        return array_map(fn (int $day) => [
            'day_of_week' => $day,
            'label' => self::DAY_LABELS[$day],
            'is_closed' => false,
            'opens_at' => null,
            'closes_at' => null,
            'note' => ['sr' => '', 'en' => ''],
        ], array_keys(self::DAY_LABELS));
    }

    /**
     * @return array{key: string, label: string, ok: bool, detail: string, link: ?string}
     */
    private function item(string $key, string $label, bool $ok, string $detail, ?string $link): array
    {
        return compact('key', 'label', 'ok', 'detail', 'link');
    }

    /**
     * Links into other CMS modules only when their routes exist.
     *
     * @param  array<string, mixed>  $query
     */
    private function adminLink(string $name, array $query): ?string
    {
        return Route::has($name) ? route($name, $query, false) : null;
    }
}
