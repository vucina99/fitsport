<?php

namespace App\Http\Presenters;

use App\Models\ClassSession;
use App\Models\Faq;
use App\Models\Location;
use App\Models\Media;
use App\Models\NewsPost;
use App\Models\OpeningHour;
use App\Models\Page;
use App\Models\Partner;
use App\Models\PricePlan;
use App\Models\TrainingType;
use App\Support\LocalizedRoutes;
use App\Support\PublicContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Turns models into the plain arrays public Vue pages receive.
 * Keeps controllers thin and keeps internal fields (notes, IDs of reviewers) out of props.
 */
class PublicPresenter
{
    public function __construct(private readonly PublicContext $context) {}

    /**
     * @return array<string, mixed>|null
     */
    public function media(?Media $media, string $locale): ?array
    {
        if ($media === null) {
            return null;
        }

        return [
            'id' => $media->id,
            'src' => $media->variantUrl('md'),
            'large' => $media->variantUrl('lg'),
            'srcset' => $media->srcset(),
            'alt' => (string) $media->getTranslation('alt', $locale),
            'caption' => $media->getTranslation('caption', $locale) ?: null,
            'width' => $media->width,
            'height' => $media->height,
            'credit' => $media->credit,
            'demo' => $media->is_demo,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function page(Page $page, string $locale): array
    {
        return [
            'key' => $page->key,
            'title' => $page->getTranslation('title', $locale),
            'lead' => $page->getTranslation('lead', $locale) ?: null,
            'body' => $page->getTranslation('body', $locale) ?: null,
            'legalDraft' => $page->isLegalDraft(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function locationCard(Location $location, string $locale): array
    {
        return [
            'id' => $location->id,
            'slug' => $location->slug,
            'name' => $location->getTranslation('name', $locale),
            'tagline' => $location->getTranslation('tagline', $locale) ?: null,
            'intro' => $location->getTranslation('intro', $locale) ?: null,
            'address' => $this->context->address($location),
            'hoursSummary' => $location->relationLoaded('openingHours') ? $this->context->hoursSummary($location, $locale) : null,
            'accent' => $location->accent,
            'demo' => $location->is_demo,
            'href' => LocalizedRoutes::url('locations.show', $locale, ['location' => $location->slug], false),
            'hero' => $this->media($location->relationLoaded('heroMedia') ? $location->heroMedia : null, $locale),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function locationDetail(Location $location, string $locale): array
    {
        return [
            ...$this->locationCard($location, $locale),
            'story' => $location->getTranslation('story', $locale) ?: null,
            'highlights' => array_values(array_filter((array) $location->getTranslation('highlights', $locale))),
            'amenities' => array_values(array_filter((array) $location->getTranslation('amenities', $locale))),
            'phone' => $location->phone,
            'phoneHref' => $location->phone && preg_match('/\d{6,}/', preg_replace('/\D/', '', $location->phone) ?? '')
                ? 'tel:'.preg_replace('/[^\d+]/', '', $location->phone)
                : null,
            'email' => $location->email,
            'mapUrl' => $location->is_verified ? $location->map_url : null,
            'verified' => $location->is_verified,
            'hours' => $this->hours($location->openingHours, $locale),
        ];
    }

    /**
     * @param  Collection<int, OpeningHour>  $hours
     * @return list<array<string, mixed>>
     */
    public function hours(Collection $hours, string $locale): array
    {
        $today = CarbonImmutable::now(config('fitsport.timezone'))->isoWeekday();

        return $hours->sortBy('day_of_week')->map(fn (OpeningHour $hour) => [
            'day' => $hour->day_of_week,
            'label' => trans("ui.days.{$hour->day_of_week}", [], $locale),
            'opens' => $hour->opensAtShort(),
            'closes' => $hour->closesAtShort(),
            'closed' => $hour->is_closed,
            'note' => $hour->getTranslation('note', $locale) ?: null,
            'today' => $hour->day_of_week === $today,
        ])->values()->all();
    }

    /**
     * Plans grouped by category, in category order.
     *
     * @param  Collection<int, PricePlan>  $plans
     * @return list<array<string, mixed>>
     */
    public function priceGroups(Collection $plans, string $locale): array
    {
        return $plans
            ->groupBy('price_category_id')
            ->map(function (Collection $group) use ($locale) {
                $category = $group->first()->category;

                return [
                    'key' => $category?->slug ?? 'other',
                    'sort' => $category?->sort_order ?? 999,
                    'title' => $category?->getTranslation('name', $locale) ?? '',
                    'description' => $category?->getTranslation('description', $locale) ?: null,
                    'plans' => $group->map(fn (PricePlan $plan) => $this->pricePlan($plan, $locale))->values()->all(),
                ];
            })
            ->sortBy('sort')
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function pricePlan(PricePlan $plan, string $locale): array
    {
        return [
            'id' => $plan->id,
            'name' => $plan->getTranslation('name', $locale),
            'description' => $plan->getTranslation('description', $locale) ?: null,
            'conditions' => $plan->getTranslation('conditions', $locale) ?: null,
            'price' => $plan->price,
            'priceFormatted' => $this->money($plan->price, $locale),
            'unit' => $plan->unit->value,
            'featured' => $plan->is_featured,
            'demo' => $plan->is_demo,
            'needsConfirmation' => $plan->needs_confirmation,
            'validFrom' => $plan->valid_from?->format('Y-m-d'),
        ];
    }

    public function money(int $amount, string $locale): string
    {
        return $locale === 'sr'
            ? number_format($amount, 0, ',', '.')
            : number_format($amount, 0, '.', ',');
    }

    /**
     * @return array<string, mixed>
     */
    public function trainingType(TrainingType $type, string $locale): array
    {
        return [
            'id' => $type->id,
            'slug' => $type->slug,
            'name' => $type->getTranslation('name', $locale),
            'summary' => $type->getTranslation('summary', $locale) ?: null,
            'description' => $type->getTranslation('description', $locale) ?: null,
            'intensity' => $type->intensity,
            'duration' => $type->duration_minutes,
            'demo' => $type->is_demo,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function session(ClassSession $session, string $locale): array
    {
        $start = $session->localStartsAt();
        $end = $session->localEndsAt();

        return [
            'id' => $session->id,
            'date' => $start->format('Y-m-d'),
            'weekday' => $start->isoWeekday(),
            'start' => $start->format('H:i'),
            'end' => $end->format('H:i'),
            'iso' => $start->toIso8601String(),
            'minutes' => (int) $start->diffInMinutes($end),
            'type' => $session->trainingType?->getTranslation('name', $locale),
            'typeSlug' => $session->trainingType?->slug,
            'trainer' => $session->trainer?->name,
            'location' => $session->location?->getTranslation('name', $locale),
            'locationSlug' => $session->location?->slug,
            'cancelled' => $session->isCancelled(),
            'cancellationReason' => $session->getTranslation('cancellation_reason', $locale) ?: null,
            'note' => $session->getTranslation('note', $locale) ?: null,
            'full' => $session->is_full,
            'demo' => $session->is_demo,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function newsCard(NewsPost $post, string $locale): array
    {
        return [
            'id' => $post->id,
            'title' => $post->getTranslation('title', $locale),
            'excerpt' => $post->getTranslation('excerpt', $locale) ?: null,
            'href' => LocalizedRoutes::url('news.show', $locale, ['slug' => $post->getTranslation('slug', $locale)], false),
            'date' => $post->published_at?->setTimezone(config('fitsport.timezone'))->format('Y-m-d'),
            'dateLabel' => $post->published_at?->setTimezone(config('fitsport.timezone'))->locale($locale === 'sr' ? 'sr_Latn' : 'en')->isoFormat('D. MMMM YYYY.'),
            'cover' => $this->media($post->relationLoaded('cover') ? $post->cover : null, $locale),
            'demo' => $post->is_demo,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function faq(Faq $faq, string $locale): array
    {
        return [
            'id' => $faq->id,
            'question' => $faq->getTranslation('question', $locale),
            'answer' => $faq->getTranslation('answer', $locale),
            'category' => $faq->category,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function partner(Partner $partner, string $locale): array
    {
        return [
            'id' => $partner->id,
            'name' => $partner->name,
            'description' => $partner->getTranslation('description', $locale) ?: null,
            'benefit' => $partner->getTranslation('benefit', $locale) ?: null,
            'url' => $partner->url,
            'logo' => $this->media($partner->relationLoaded('logo') ? $partner->logo : null, $locale),
            'demo' => $partner->is_demo,
        ];
    }
}
