<template>
    <div>
        <section class="fs-hero">
            <div class="fs-hero__stripes" aria-hidden="true"></div>
            <div class="container-xxl fs-hero__grid">
                <div class="fs-hero__text">
                    <p class="fs-kicker">{{ kicker }}</p>
                    <h1 class="fs-display fs-hero__title" :style="titleMetrics">
                        <span
                            v-for="(line, index) in titleLines"
                            :key="index"
                            class="line"
                            :class="{ 'line--indent': index === 1 && titleLines.length > 2 }"
                        >
                            <em v-if="index === titleLines.length - 1 && titleLines.length > 1">{{ line }}</em>
                            <template v-else>{{ line }}</template>
                            {{ ' ' }}
                        </span>
                    </h1>
                    <p v-if="page.lead" class="fs-hero__lead">{{ page.lead }}</p>
                    <div class="fs-hero__actions">
                        <Link :href="$url('pricing')" class="fs-btn">
                            {{ $t('home.cta_pricing') }}
                            <ArrowIcon />
                        </Link>
                        <Link :href="$url('schedule')" class="fs-btn fs-btn--ghost">{{ $t('home.cta_schedule') }}</Link>
                    </div>
                    <ul class="fs-hero__facts">
                        <li v-if="hero.opens && hero.closes">
                            <strong>{{ hero.opens }}-{{ hero.closes }}</strong
                            >{{ $t('home.facts_hours') }}
                        </li>
                        <li>
                            <strong>{{ $t('home.facts_parking') }}</strong>{{ $t('home.facts_parking_sub') }}
                        </li>
                        <li>
                            <strong>{{ $t('home.facts_equipment') }}</strong>{{ $t('home.facts_equipment_sub') }}
                        </li>
                    </ul>
                </div>
                <div class="fs-hero__visual">
                    <ArtFrame variant="monogram" tone="ink" cut eager />
                </div>
            </div>
        </section>

        <nav class="fs-finder" :aria-label="$t('home.finder_title')">
            <div class="container-xxl">
                <ol class="fs-finder__list">
                    <li v-for="(item, index) in finder" :key="item.key" class="fs-finder__item">
                        <Link :href="item.href">
                            <span class="fs-finder__num">{{ String(index + 1).padStart(2, '0') }}</span>
                            <span class="fs-finder__label">
                                {{ item.label }}
                                <small>{{ item.sub }}</small>
                            </span>
                            <ArrowIcon class-name="fs-finder__arrow" />
                        </Link>
                    </li>
                </ol>
            </div>
        </nav>

        <section v-if="locations.length" class="fs-section">
            <div class="container-xxl">
                <header class="fs-section__head fs-section__head--split">
                    <div>
                        <p class="fs-kicker">{{ $t('home.locations_kicker') }}</p>
                        <h2>{{ $t('home.locations_title') }}</h2>
                    </div>
                </header>
                <div class="fs-locations">
                    <LocationTile
                        v-for="(location, index) in locations"
                        :key="location.id"
                        :location="location"
                        :index="index"
                    />
                </div>
            </div>
        </section>

        <section v-if="programs.length" class="fs-section fs-section--paper">
            <div class="container-xxl">
                <header class="fs-section__head fs-section__head--split">
                    <div>
                        <p class="fs-kicker">{{ $t('home.programs_kicker') }}</p>
                        <h2>{{ $t('home.programs_title') }}</h2>
                    </div>
                    <div>
                        <Link :href="$url('trainings')" class="fs-link-arrow">
                            {{ $t('home.programs_all') }}
                            <ArrowIcon class-name="" />
                        </Link>
                    </div>
                </header>
                <ProgramRows :programs="programs" />
            </div>
        </section>

        <section class="fs-section fs-section--deep">
            <div class="container-xxl">
                <div class="row g-4 g-lg-5 align-items-start">
                    <div class="col-lg-5">
                        <p class="fs-kicker">{{ $t('home.pricing_kicker') }}</p>
                        <h2 class="mb-4">{{ $t('home.pricing_title') }}</h2>
                        <div v-if="featuredPrice" class="fs-pricecard">
                            <p class="mb-0 fw-bold">
                                {{ featuredPrice.name }}
                                <span v-if="pricesLocation" class="text-soft fw-normal">, {{ pricesLocation }}</span>
                            </p>
                            <div class="fs-pricecard__amount">
                                <span class="fs-numeral">{{ featuredPrice.priceFormatted }}</span>
                                <span>{{ $t('rsd') }} / {{ $t(`pricing.per.${featuredPrice.unit}`) }}</span>
                            </div>
                            <ul v-if="otherPrices.length">
                                <li v-for="plan in otherPrices" :key="plan.id">
                                    <span>{{ plan.name }}</span>
                                    <strong>{{ plan.priceFormatted }} {{ $t('rsd') }}</strong>
                                </li>
                            </ul>
                            <Link :href="$url('pricing')" class="fs-btn fs-btn--dark w-100">
                                {{ $t('home.pricing_all') }}
                                <ArrowIcon />
                            </Link>
                        </div>
                    </div>
                    <div class="col-lg-6 offset-lg-1">
                        <p class="fs-kicker">{{ $t('home.upcoming_kicker') }}</p>
                        <h2 class="mb-4">{{ $t('home.upcoming_title') }}</h2>
                        <ul v-if="upcoming.length" class="fs-upcoming">
                            <li v-for="session in upcoming" :key="session.id">
                                <time :datetime="session.iso">
                                    {{ session.start }}
                                    <small>{{ dayLabel(session) }}</small>
                                </time>
                                <span class="fs-upcoming__name">
                                    {{ session.type }}
                                    <span v-if="session.demo" class="fs-demo-badge ms-1">{{ $t('demo') }}</span>
                                    <span v-if="session.cancelled" class="fs-session__status d-block">{{
                                        $t('schedule.cancelled')
                                    }}</span>
                                </span>
                                <span class="fs-upcoming__where">{{ session.location }}</span>
                            </li>
                        </ul>
                        <p v-else class="text-soft">{{ $t('home.upcoming_empty') }}</p>
                        <Link :href="$url('schedule')" class="fs-link-arrow mt-3">
                            {{ $t('home.upcoming_all') }}
                            <ArrowIcon class-name="" />
                        </Link>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="news.length" class="fs-section">
            <div class="container-xxl">
                <header class="fs-section__head fs-section__head--split">
                    <div>
                        <p class="fs-kicker">{{ $t('home.news_kicker') }}</p>
                        <h2>{{ $t('home.news_title') }}</h2>
                    </div>
                    <div>
                        <Link :href="$url('news')" class="fs-link-arrow">
                            {{ $t('home.news_all') }}
                            <ArrowIcon class-name="" />
                        </Link>
                    </div>
                </header>
                <div class="fs-newsgrid">
                    <NewsCard
                        v-for="(post, index) in news"
                        :key="post.id"
                        :post="post"
                        :variant="artVariants[index % artVariants.length]"
                    />
                </div>
            </div>
        </section>

        <CtaBand />
    </div>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import ArtFrame from '@/components/public/ArtFrame.vue';
import CtaBand from '@/components/public/CtaBand.vue';
import LocationTile from '@/components/public/LocationTile.vue';
import NewsCard from '@/components/public/NewsCard.vue';
import ProgramRows from '@/components/public/ProgramRows.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { LocationCard, NewsItem, PagePayload, PricePlanItem, Program, SessionItem } from '@/types/content';

export default defineComponent({
    name: 'HomePage',
    components: { Link, ArrowIcon, ArtFrame, CtaBand, LocationTile, NewsCard, ProgramRows },
    layout: PublicLayout,
    props: {
        page: { type: Object as PropType<PagePayload>, required: true },
        hero: {
            type: Object as PropType<{ hours: string | null; opens: string | null; closes: string | null }>,
            required: true,
        },
        locations: { type: Array as PropType<LocationCard[]>, default: () => [] },
        programs: { type: Array as PropType<Program[]>, default: () => [] },
        prices: { type: Array as PropType<PricePlanItem[]>, default: () => [] },
        pricesLocation: { type: String as PropType<string | null>, default: null },
        upcoming: { type: Array as PropType<SessionItem[]>, default: () => [] },
        news: { type: Array as PropType<NewsItem[]>, default: () => [] },
    },
    data() {
        return {
            artVariants: ['track', 'grid', 'pulse'] as const,
        };
    },
    computed: {
        /** Editors control the designed line breaks with "|" in the page title. */
        titleLines(): string[] {
            return this.page.title
                .split('|')
                .map((line) => line.trim())
                .filter(Boolean);
        },
        titleMetrics(): Record<string, string> {
            // Longest designed line and longest word (in characters) let CSS size the
            // display type so editor copy never clips or breaks mid-word.
            const lines = this.titleLines.length ? this.titleLines : [''];
            const longestLine = Math.max(...lines.map((line) => line.length), 6);
            const longestWord = Math.max(...lines.flatMap((line) => line.split(/\s+/)).map((word) => word.length), 4);
            return { '--title-line': String(longestLine), '--title-word': String(longestWord) };
        },
        kicker(): string {
            const primary = this.locations.find((location) => !location.demo);
            return primary ? `Pančevo · ${primary.name}` : 'Pančevo';
        },
        featuredPrice(): PricePlanItem | undefined {
            return this.prices.find((plan) => plan.featured) ?? this.prices[0];
        },
        otherPrices(): PricePlanItem[] {
            return this.prices.filter((plan) => plan !== this.featuredPrice).slice(0, 3);
        },
        finder(): { key: string; label: string; sub: string; href: string }[] {
            return [
                {
                    key: 'locations',
                    label: this.$t('home.finder_location'),
                    sub: this.$t('home.finder_location_sub'),
                    href: this.$url('locations'),
                },
                {
                    key: 'pricing',
                    label: this.$t('home.finder_pricing'),
                    sub: this.$t('home.finder_pricing_sub'),
                    href: this.$url('pricing'),
                },
                {
                    key: 'schedule',
                    label: this.$t('home.finder_schedule'),
                    sub: this.$t('home.finder_schedule_sub'),
                    href: this.$url('schedule'),
                },
                {
                    key: 'contact',
                    label: this.$t('home.finder_contact'),
                    sub: this.$t('home.finder_contact_sub'),
                    href: this.$url('contact'),
                },
            ];
        },
    },
    methods: {
        dayLabel(session: SessionItem): string {
            return `${this.$t(`days_short.${session.weekday}`)} ${session.date.slice(8, 10)}.${session.date.slice(5, 7)}.`;
        },
    },
});
</script>
