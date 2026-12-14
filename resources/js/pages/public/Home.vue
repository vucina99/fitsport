<template>
    <div>
        <section class="fs-hero">
            <img
                class="fs-hero__mark"
                src="/img/brand/monogram-negative-1080.webp"
                alt=""
                width="1068"
                height="386"
                fetchpriority="high"
            />
            <div class="container-xxl">
                <div class="fs-hero__text">
                    <p class="fs-kicker">{{ $t('home.hero_kicker') }}</p>
                    <h1 class="fs-display fs-hero__title">
                        <span v-for="(line, index) in titleLines" :key="index" class="line">
                            <em v-if="index === titleLines.length - 1 && titleLines.length > 1">{{ line }}</em>
                            <template v-else>{{ line }}</template>
                            {{ ' ' }}
                        </span>
                    </h1>
                    <p v-if="page.lead" class="fs-hero__lead">{{ $nb(page.lead) }}</p>
                    <div class="fs-hero__actions">
                        <Link :href="$url('one-pass')" class="fs-btn">
                            {{ $t('home.cta_onepass') }}
                            <ArrowIcon />
                        </Link>
                        <button type="button" class="fs-btn fs-btn--ghost" aria-haspopup="dialog" @click="openApp">
                            <svg
                                class="fs-btn__icon"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.6"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                                focusable="false"
                            >
                                <path d="M7 2h10v20H7z" />
                                <path d="M11 18h2" />
                            </svg>
                            {{ $t('home.cta_app') }}
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="clubs.length" class="fs-pick" aria-labelledby="pick-title">
            <div class="container-xxl">
                <h2 id="pick-title" class="visually-hidden">{{ $t('home.choose_location') }}</h2>
                <ul class="fs-pick__grid">
                    <li v-for="club in clubs" :key="club.slug" class="fs-pickcard">
                        <p class="fs-pickcard__brand">
                            Fit Sport
                            <span v-if="club.demo" class="fs-demo-badge ms-1">{{ $t('demo') }}</span>
                            <span v-if="club.openingSoon" class="fs-soon-badge ms-1">{{
                                $t('locations.opening_soon')
                            }}</span>
                        </p>
                        <h3 class="fs-pickcard__name">
                            <Link :href="club.href">{{ club.name }}</Link>
                        </h3>
                        <p v-if="club.tagline" class="fs-pickcard__tagline">{{ club.tagline }}</p>
                        <dl class="fs-pickcard__facts">
                            <div>
                                <dt>{{ $t('locations.address') }}</dt>
                                <dd>
                                    <MapLink v-if="club.address" :href="club.mapsHref" :address="club.address" />
                                    <template v-else>{{ $t('locations.details_soon') }}</template>
                                </dd>
                            </div>
                            <div v-if="club.hoursSummary && !site.sharedHours">
                                <dt>{{ $t('locations.hours') }}</dt>
                                <dd class="tabular">{{ club.hoursSummary }}</dd>
                            </div>
                        </dl>
                        <div class="fs-pickcard__actions">
                            <a v-if="club.phone && club.phoneHref" :href="club.phoneHref" class="fs-pickcard__phone">
                                <svg
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.6"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    aria-hidden="true"
                                >
                                    <path
                                        d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2Z"
                                    />
                                </svg>
                                {{ club.phone }}
                            </a>
                            <Link
                                :href="club.href"
                                class="fs-link-arrow"
                                :aria-label="`${$t('locations.open')}: Fit Sport ${club.name}`"
                            >
                                {{ $t('locations.open') }}
                                <ArrowIcon class-name="" />
                            </Link>
                        </div>
                    </li>
                </ul>
            </div>
        </section>

        <section class="fs-section fs-about" aria-labelledby="about-title">
            <div class="container-xxl">
                <div class="fs-about__grid">
                    <div class="fs-about__copy">
                        <p class="fs-kicker">{{ $t('home.about_kicker') }}</p>
                        <h2 id="about-title" class="fs-about__title">
                            {{ $t('home.about_title_1') }}
                            <em>{{ $t('home.about_title_2') }}</em>
                        </h2>
                        <div v-if="page.body" class="fs-prose fs-about__body" v-html="page.body"></div>
                        <Link :href="$url('about')" class="fs-link-arrow mt-2">
                            {{ $t('home.about_more') }}
                            <ArrowIcon class-name="" />
                        </Link>
                    </div>
                    <ul class="fs-about__stats">
                        <li class="fs-about__stat fs-about__stat--lead">
                            <strong>14+</strong>
                            <span>{{ $t('home.about_stat_years') }}</span>
                        </li>
                        <li class="fs-about__stat">
                            <strong>{{ clubs.length || 3 }}</strong>
                            <span>{{ $t('home.about_stat_clubs') }}</span>
                        </li>
                        <li class="fs-about__stat">
                            <strong>1</strong>
                            <span>{{ $t('home.about_stat_membership') }}</span>
                        </li>
                        <li class="fs-about__stat">
                            <strong>06-23</strong>
                            <span>{{ $t('home.about_stat_hours') }}</span>
                        </li>
                    </ul>
                </div>
            </div>
        </section>

        <OnePassBand v-if="onePass" :offer="onePass" />

        <section v-if="programs.length" class="fs-section fs-section--paper">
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
                <ProgramGrid :programs="programs" />
            </div>
        </section>

        <section class="fs-section fs-section--deep">
            <div class="container-xxl">
                <div class="row gx-4 gx-lg-5 gy-5 align-items-start">
                    <div class="col-lg-5">
                        <p class="fs-kicker">{{ $t('home.pricing_kicker') }}</p>
                        <h2 class="mb-5">{{ $t('home.pricing_title') }}</h2>
                        <div v-if="featuredPrice" class="fs-pricecard">
                            <p class="mb-0 small text-soft">
                                {{ $nb(featuredPrice.name) }}
                            </p>
                            <div class="fs-pricecard__amount">
                                <span class="fs-numeral">{{ featuredPrice.priceFormatted }}</span>
                                <span>{{ $t('rsd') }} / {{ $t(`pricing.per.${featuredPrice.unit}`) }}</span>
                            </div>
                            <ul v-if="otherPrices.length">
                                <li v-for="plan in otherPrices" :key="plan.id">
                                    <span>{{ $nb(plan.name) }}</span>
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

        <NewsletterBand />
    </div>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import MapLink from '@/components/public/MapLink.vue';
import NewsCard from '@/components/public/NewsCard.vue';
import NewsletterBand from '@/components/public/NewsletterBand.vue';
import OnePassBand from '@/components/public/OnePassBand.vue';
import ProgramGrid from '@/components/public/ProgramGrid.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { openAppDownload } from '@/lib/app-download';
import type {
    LocationCard,
    NewsItem,
    OnePassOffer,
    PagePayload,
    PricePlanItem,
    Program,
    SessionItem,
} from '@/types/content';
import type { SiteInfo, SiteLocation } from '@/types/models';

export default defineComponent({
    name: 'HomePage',
    components: { Link, ArrowIcon, MapLink, NewsCard, NewsletterBand, OnePassBand, ProgramGrid },
    layout: PublicLayout,
    props: {
        page: { type: Object as PropType<PagePayload>, required: true },
        locations: { type: Array as PropType<LocationCard[]>, default: () => [] },
        programs: { type: Array as PropType<Program[]>, default: () => [] },
        prices: { type: Array as PropType<PricePlanItem[]>, default: () => [] },
        onePass: { type: Object as PropType<OnePassOffer | null>, default: null },
        upcoming: { type: Array as PropType<SessionItem[]>, default: () => [] },
        news: { type: Array as PropType<NewsItem[]>, default: () => [] },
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
        /** Every club with its own contact details; taglines come from the location cards. */
        clubs(): (SiteLocation & { tagline: string | null })[] {
            const taglines = new Map(this.locations.map((location) => [location.slug, location.tagline]));
            return (this.site.locations ?? []).map((club) => ({ ...club, tagline: taglines.get(club.slug) ?? null }));
        },
        featuredPrice(): PricePlanItem | undefined {
            return this.prices.find((plan) => plan.featured) ?? this.prices[0];
        },
        otherPrices(): PricePlanItem[] {
            return this.prices.filter((plan) => plan !== this.featuredPrice).slice(0, 4);
        },
    },
    methods: {
        openApp(): void {
            openAppDownload();
        },
        dayLabel(session: SessionItem): string {
            return `${this.$t(`days_short.${session.weekday}`)} ${Number(session.date.slice(8, 10))}.${Number(session.date.slice(5, 7))}.`;
        },
    },
});
</script>
