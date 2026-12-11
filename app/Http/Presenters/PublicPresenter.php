<?php

namespace App\Http\Presenters;

use App\Content\ClassSlot;
use App\Content\Club;
use App\Content\ContentFiles;
use App\Content\Page;
use App\Content\Photo;
use App\Content\PricePlan;
use App\Content\Programme;
use App\Models\Media;
use App\Models\NewsPost;
use App\Support\LocalizedRoutes;
use App\Support\PublicContext;
use Carbon\CarbonImmutable;

/**
 * Turns site content and news records into the plain arrays public Vue pages
 * receive (shapes in resources/js/types/content.ts). Keeps controllers thin
 * and internal notes out of props.
 */
class PublicPresenter
{
    public function __construct(private readonly PublicContext $context) {}

    /**
     * An uploaded news cover.
     *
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
            'thumb' => $media->variantUrl('sm'),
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
     * A club photo from public/img, same shape as an uploaded image.
     *
     * @return array<string, mixed>|null
     */
    public function photo(?Photo $photo, string $locale): ?array
    {
        if ($photo === null) {
            return null;
        }

        $size = $photo->dimensions();

        return [
            'id' => $photo->id,
            'src' => $photo->url('md'),
            'thumb' => $photo->url('sm'),
            'large' => $photo->url(),
            'srcset' => $photo->srcset(),
            'alt' => $photo->alt($locale),
            'caption' => null,
            'width' => $size[0] ?? null,
            'height' => $size[1] ?? null,
            'credit' => null,
            'demo' => false,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function page(Page $page, string $locale): array
    {
        return [
            'key' => $page->key,
            'title' => $page->title($locale),
            'lead' => $page->text('lead', $locale),
            'body' => $page->text('body', $locale),
            'legalDraft' => $page->legalDraft,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function locationCard(Club $club, string $locale): array
    {
        return [
            'id' => $club->id,
            'slug' => $club->slug,
            'name' => $club->name($locale),
            'tagline' => $club->text('tagline', $locale),
            'intro' => $club->text('intro', $locale),
            'address' => $club->address(),
            'mapsHref' => $club->mapsHref(),
            'hoursSummary' => $this->context->hoursSummary($club, $locale),
            'accent' => $club->accent,
            'demo' => false,
            'openingSoon' => $club->openingSoon,
            'href' => LocalizedRoutes::url('locations.show', $locale, ['location' => $club->slug], false),
            'hero' => $this->photo($club->hero, $locale),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function locationDetail(Club $club, string $locale): array
    {
        return [
            ...$this->locationCard($club, $locale),
            'story' => $club->text('story', $locale),
            'highlights' => $club->list('highlights', $locale),
            'amenities' => $club->list('amenities', $locale),
            'phone' => $club->phone,
            'phoneHref' => $this->context->phoneHref($club->phone),
            'email' => $club->email,
            'mapUrl' => $club->verified ? $club->mapUrl : null,
            'verified' => $club->verified,
            'hasSchedule' => $club->hasSchedule,
            'hours' => $this->hours($club, $locale),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function hours(Club $club, string $locale): array
    {
        $today = CarbonImmutable::now(config('fitsport.timezone'))->isoWeekday();
        $rows = [];

        for ($day = 1; $day <= 7; $day++) {
            if (! array_key_exists($day, $club->hours)) {
                continue;
            }

            $window = $club->hours[$day];
            $rows[] = [
                'day' => $day,
                'label' => trans("ui.days.{$day}", [], $locale),
                'opens' => $window[0] ?? null,
                'closes' => $window[1] ?? null,
                'closed' => $window === null,
                'note' => null,
                'today' => $day === $today,
            ];
        }

        return $rows;
    }

    /**
     * Plans grouped by category, in category order.
     *
     * @param  list<PricePlan>  $plans
     * @param  array<string, array{category: array<string, mixed>, note: array<string, string>}>  $notes  a note under a group heading, by category slug (PriceList::groupNotes)
     * @return list<array<string, mixed>>
     */
    public function priceGroups(array $plans, string $locale, array $notes = []): array
    {
        $groups = [];
        $rates = $this->onePassRates($plans, $locale);

        foreach ($plans as $plan) {
            $category = $plan->category;
            $groups[$category['slug']] ??= [
                'key' => $category['slug'],
                'sort' => $category['sort'],
                'title' => (string) ContentFiles::localized($category['name'], $locale),
                'description' => ContentFiles::localized($category['description'], $locale) ?: null,
                'note' => null,
                'noteKind' => null,
                'plans' => [],
            ];
            $groups[$category['slug']]['plans'][] = $this->pricePlan($plan, $locale, $rates);
        }

        // A noted group shows even without plans: its heading and the note say why it is empty here.
        foreach ($notes as $slug => $entry) {
            $groups[$slug] ??= [
                'key' => $slug,
                'sort' => $entry['category']['sort'],
                'title' => (string) ContentFiles::localized($entry['category']['name'], $locale),
                'description' => ContentFiles::localized($entry['category']['description'], $locale) ?: null,
                'note' => null,
                'noteKind' => null,
                'plans' => [],
            ];
            $groups[$slug]['note'] = ContentFiles::localized($entry['note'], $locale) ?: null;
            // "info" is a plain note; "fitpass" / "fitpass-no" show as a FitPass card with a tick or a cross.
            $groups[$slug]['noteKind'] = $entry['note']['kind'] ?? 'info';
        }

        usort($groups, fn (array $a, array $b) => $a['sort'] <=> $b['sort']);

        return array_map(fn (array $group) => array_diff_key($group, ['sort' => true]), $groups);
    }

    /**
     * The One Pass instalments of a price list, longest first: what a group class
     * One Pass covers costs a month on each term.
     *
     * @param  iterable<PricePlan>  $plans
     * @return list<array{months: int, price: int, priceFormatted: string}>
     */
    public function onePassRates(iterable $plans, string $locale): array
    {
        $rates = [];
        foreach ($plans as $plan) {
            if ($plan->categorySlug() === 'one-pass' && $plan->commitmentMonths !== null) {
                $rates[] = ['months' => $plan->commitmentMonths, 'price' => $plan->price, 'priceFormatted' => $this->money($plan->price, $locale)];
            }
        }
        usort($rates, fn (array $a, array $b) => $b['months'] <=> $a['months']);

        return $rates;
    }

    /**
     * @param  list<array{months: int, price: int, priceFormatted: string}>  $onePassRates  shown on a plan One Pass covers
     * @return array<string, mixed>
     */
    public function pricePlan(PricePlan $plan, string $locale, array $onePassRates = []): array
    {
        return [
            'id' => $plan->id,
            'name' => $plan->name($locale),
            'description' => $plan->text('description', $locale),
            'conditions' => $plan->text('conditions', $locale),
            'price' => $plan->price,
            'priceFormatted' => $this->money($plan->price, $locale),
            'unit' => $plan->unit->value,
            'commitmentMonths' => $plan->commitmentMonths,
            'commitmentTotalFormatted' => $plan->commitmentMonths ? $this->money($plan->price * $plan->commitmentMonths, $locale) : null,
            'featured' => $plan->featured,
            'demo' => $plan->demo,
            'needsConfirmation' => false,
            'validFrom' => null,
            'onePassRates' => $plan->withOnePass ? $onePassRates : [],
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
    public function trainingType(Programme $programme, string $locale): array
    {
        return [
            'id' => $programme->id,
            'slug' => $programme->slug,
            'name' => $programme->name($locale),
            'summary' => $programme->text('summary', $locale),
            'description' => $programme->text('description', $locale),
            'intensity' => $programme->intensity,
            'duration' => $programme->duration,
            'demo' => false,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function session(ClassSlot $slot, string $locale): array
    {
        return [
            'id' => $slot->id,
            'date' => $slot->startsAt->format('Y-m-d'),
            'weekday' => $slot->startsAt->isoWeekday(),
            'start' => $slot->startsAt->format('H:i'),
            'end' => $slot->endsAt->format('H:i'),
            'iso' => $slot->startsAt->toIso8601String(),
            'minutes' => (int) $slot->startsAt->diffInMinutes($slot->endsAt),
            'type' => $slot->programme->name($locale),
            'typeSlug' => $slot->programme->slug,
            'trainer' => $slot->coach,
            'location' => $slot->club->name($locale),
            'locationSlug' => $slot->club->slug,
            'cancelled' => false,
            'cancellationReason' => null,
            'note' => $slot->note($locale),
            'full' => false,
            'demo' => false,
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
     * @param  array{id: int, category: ?string, question: array<string, string>, answer: array<string, string>}  $faq
     * @return array<string, mixed>
     */
    public function faq(array $faq, string $locale): array
    {
        return [
            'id' => $faq['id'],
            'question' => (string) ContentFiles::localized($faq['question'], $locale),
            'answer' => (string) ContentFiles::localized($faq['answer'], $locale),
            'category' => $faq['category'],
        ];
    }

    /**
     * @param  array{id: int, name: string, group: string, logo: ?string, surface: string, url: ?string, category: ?array<string, string>, description: ?array<string, string>, benefit: ?array<string, string>}  $partner
     * @return array<string, mixed>
     */
    public function partner(array $partner, string $locale): array
    {
        return [
            'id' => $partner['id'],
            'name' => $partner['name'],
            'group' => $partner['group'],
            'category' => ContentFiles::localized($partner['category'], $locale) ?: null,
            'description' => ContentFiles::localized($partner['description'], $locale) ?: null,
            'benefit' => ContentFiles::localized($partner['benefit'], $locale) ?: null,
            'url' => $partner['url'],
            'logo' => $this->partnerLogo($partner['logo']),
            'surface' => $partner['surface'],
            'demo' => false,
        ];
    }

    /**
     * The logo file with its size (the page scales every logo to the same visual weight
     * from its proportions), or null while the file is missing.
     *
     * @return array{src: string, width: int, height: int}|null
     */
    private function partnerLogo(?string $path): ?array
    {
        $file = $path !== null ? public_path($path) : null;
        $size = $file !== null && is_file($file) ? @getimagesize($file) : false;

        return $size ? ['src' => asset($path), 'width' => (int) $size[0], 'height' => (int) $size[1]] : null;
    }
}
