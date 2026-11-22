<template>
    <div>
        <section class="fs-hero">
            <div class="container-xxl">
                <div class="fs-hero__grid">
                    <div class="fs-hero__text">
                        <p class="fs-kicker">{{ kicker }}</p>
                        <h1 class="fs-display fs-hero__title">
                            <span v-for="(line, index) in titleLines" :key="index" class="line">
                                <em v-if="index === titleLines.length - 1 && titleLines.length > 1">{{ line }}</em>
                                <template v-else>{{ line }}</template>
                                {{ ' ' }}
                            </span>
                        </h1>
                        <p v-if="page.lead" class="fs-hero__lead">{{ page.lead }}</p>
                        <div class="fs-hero__actions">
                            <Link :href="$url('contact')" class="fs-btn">
                                {{ $t('drawer.cta') }}
                                <ArrowIcon />
                            </Link>
                            <Link :href="$url('pricing')" class="fs-btn fs-btn--ghost">{{
                                $t('home.cta_pricing')
                            }}</Link>
                        </div>
                    </div>

                    <div class="fs-hero__visual">
                        <img
                            class="fs-hero__mark"
                            src="/img/brand/monogram-1280.webp"
                            alt=""
                            width="1280"
                            height="452"
                        />
                        <aside class="fs-today" :aria-label="$t('home.today_title')">
                            <div class="fs-today__head">
                                <span class="fs-today__status" :class="{ 'is-open': openNow === true }">
                                    <span class="fs-today__dot" aria-hidden="true"></span>
                                    {{ statusLabel }}
                                </span>
                                <span v-if="hero.opens && hero.closes" class="fs-today__hours">
                                    {{ hero.opens }}-{{ hero.closes }}
                                </span>
                            </div>
                            <p class="fs-today__club">
                                <strong>Fit Sport {{ primaryName }}</strong>
                                <template v-if="site.address">{{ site.address }}</template>
                            </p>

                            <p class="fs-today__label">{{ $t('home.next_classes') }}</p>
                            <ul v-if="nextClasses.length" class="fs-today__list">
                                <li v-for="session in nextClasses" :key="session.id">
                                    <time :datetime="session.iso">{{ session.start }}</time>
                                    <span>
                                        {{ session.type }}
                                        <span v-if="session.demo" class="fs-demo-badge ms-1">{{ $t('demo') }}</span>
                                    </span>
                                    <small>{{ dayLabel(session) }}</small>
                                </li>
                            </ul>
                            <p v-else class="fs-today__empty">{{ $t('home.upcoming_empty') }}</p>

                            <Link v-if="featuredPrice" :href="$url('pricing')" class="fs-today__price">
                                <span>
                                    <small>{{ featuredPrice.name }}</small>
                                    <strong>{{ featuredPrice.priceFormatted }} {{ $t('rsd') }}</strong>
                                </span>
                                <ArrowIcon class-name="" />
                            </Link>
                        </aside>
                    </div>
                </div>
            </div>
        </section>

        <nav class="fs-section--tight" :aria-label="$t('home.finder_title')">
            <div class="container-xxl">
                <ul class="fs-quick">
                    <li v-for="item in finder" :key="item.key">
                        <Link :href="item.href">
                            <span>
                                <strong>{{ item.label }}</strong>
                                <small>{{ item.sub }}</small>
                            </span>
                            <ArrowIcon class-name="" />
                        </Link>
                    </li>
                </ul>
            </div>
        </nav>

        <section v-if="locations.length" class="fs-section fs-section--paper">
            <div class="container-xxl">
                <header class="fs-section__head fs-section__head--split">
                    <div>
                        <p class="fs-kicker">{{ $t('home.locations_kicker') }}</p>
                        <h2>{{ $t('home.locations_title') }}</h2>
                    </div>
                    <Link :href="$url('locations')" class="fs-link-arrow">
                        {{ $t('nav.locations') }}
                        <ArrowIcon class-name="" />
                    </Link>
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

        <section v-if="programs.length" class="fs-section">
            <div class="container-xxl">
                <header class="fs-section__head fs-section__head--split">
                    <div>
                        <p class="fs-kicker">{{ $t('home.programs_kicker') }}</p>
                        <h2>{{ $t('home.programs_title') }}</h2>
                    </div>
                    <Link :href="$url('trainings')" class="fs-link-arrow">
                        {{ $t('home.programs_all') }}
                        <ArrowIcon class-name="" />
                    </Link>
                </header>
                <ProgramRows :programs="programs" />
            </div>
        </section>

        <section class="fs-section fs-section--deep">
            <div class="container-xxl">
                <div class="row g-5 align-items-start">
                    <div class="col-lg-5">
                        <p class="fs-kicker">{{ $t('home.pricing_kicker') }}</p>
                        <h2 class="mb-5">{{ $t('home.pricing_title') }}</h2>
                        <div v-if="featuredPrice" class="fs-pricecard">
                            <p class="mb-0 small text-soft">
                                {{ featuredPrice.name
                                }}<template v-if="pricesLocation"> · {{ pricesLocation }}</template>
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
                        <h2 class="mb-5">{{ $t('home.upcoming_title') }}</h2>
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
                        <Link :href="$url('schedule')" class="fs-link-arrow mt-4">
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
                    <Link :href="$url('news')" class="fs-link-arrow">
                        {{ $t('home.news_all') }}
                        <ArrowIcon class-name="" />
                    </Link>
                </header>
                <div class="fs-newsgrid">
                    <NewsCard v-for="post in news" :key="post.id" :post="post" />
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
import CtaBand from '@/components/public/CtaBand.vue';
import LocationTile from '@/components/public/LocationTile.vue';
import NewsCard from '@/components/public/NewsCard.vue';
import ProgramRows from '@/components/public/ProgramRows.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { LocationCard, NewsItem, PagePayload, PricePlanItem, Program, SessionItem } from '@/types/content';
import type { SiteInfo } from '@/types/models';

/** Current wall-clock time in Pančevo as "HH:MM" (browser only). */
function belgradeTime(): string {
    return new Intl.DateTimeFormat('en-GB', {
        timeZone: 'Europe/Belgrade',
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    }).format(new Date());
}

export default defineComponent({
    name: 'HomePage',
    components: { Link, ArrowIcon, CtaBand, LocationTile, NewsCard, ProgramRows },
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
            // Known only in the browser, so server and client render the same first frame.
            openNow: null as boolean | null,
        };
    },
    computed: {
        site(): SiteInfo {
            return this.$page.props.site;
        },
        /** Editors control the designed line breaks with "|" in the page title. */
        titleLines(): string[] {
            return this.page.title
                .split('|')
                .map((line) => line.trim())
                .filter(Boolean);
        },
        primaryName(): string {
            return this.locations.find((location) => !location.demo)?.name ?? this.pricesLocation ?? '';
        },
        kicker(): string {
            return this.primaryName ? `Pančevo · ${this.primaryName}` : 'Pančevo';
        },
        statusLabel(): string {
            if (this.openNow === null) return this.$t('home.hours_today');
            return this.openNow ? this.$t('home.open_now') : this.$t('home.closed_now');
        },
        nextClasses(): SessionItem[] {
            return this.upcoming.filter((session) => !session.cancelled).slice(0, 3);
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
    mounted() {
        if (this.hero.opens && this.hero.closes) {
            const now = belgradeTime();
            this.openNow = now >= this.hero.opens && now < this.hero.closes;
        }
    },
    methods: {
        dayLabel(session: SessionItem): string {
            return `${this.$t(`days_short.${session.weekday}`)} ${Number(session.date.slice(8, 10))}.${Number(session.date.slice(5, 7))}.`;
        },
    },
});
</script>
