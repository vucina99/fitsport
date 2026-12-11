<template>
    <div>
        <section class="fs-lochero" :data-accent="location.accent">
            <img
                class="fs-headmark fs-headmark--soft"
                src="/img/brand/monogram-negative-1080.webp"
                alt=""
                width="1068"
                height="386"
                aria-hidden="true"
            />
            <div class="container-xxl">
                <nav class="fs-crumbs" :aria-label="$t('breadcrumb')">
                    <ol>
                        <li>
                            <Link :href="$url('home')">{{ $t('nav.home') }}</Link>
                        </li>
                        <li>
                            <Link :href="$url('locations')">{{ $t('nav_group.locations') }}</Link>
                        </li>
                        <li>
                            <span aria-current="page">{{ location.name }}</span>
                        </li>
                    </ol>
                </nav>
                <div class="fs-lochero__grid">
                    <div>
                        <p v-if="location.tagline" class="fs-kicker">{{ location.tagline }}</p>
                        <h1 class="fs-display fs-lochero__title">
                            <small>{{ titleParts.brand }}</small>
                            {{ titleParts.place }}
                            <span v-if="location.demo" class="fs-demo-badge align-middle">{{ $t('demo') }}</span>
                            <span v-if="location.openingSoon" class="fs-soon-badge align-middle">{{
                                $t('locations.opening_soon')
                            }}</span>
                        </h1>
                        <p v-if="location.intro" class="lead">{{ location.intro }}</p>
                        <div class="fs-hero__actions mt-4">
                            <a href="#upit" class="fs-btn">
                                {{ $t('contact.form_title') }}
                                <ArrowIcon />
                            </a>
                            <a v-if="location.phoneHref" :href="location.phoneHref" class="fs-btn fs-btn--ghost">{{
                                location.phone
                            }}</a>
                        </div>
                    </div>
                    <aside class="fs-lochero__card" :aria-label="$t('locations.section_contact')">
                        <dl>
                            <template v-if="location.address">
                                <dt>{{ $t('locations.address') }}</dt>
                                <dd>
                                    <MapLink :href="location.mapsHref" :address="location.address" :icon="false" />
                                </dd>
                            </template>
                            <template v-if="location.hoursSummary">
                                <dt>{{ $t('locations.hours') }}</dt>
                                <dd class="tabular">{{ location.hoursSummary }}</dd>
                            </template>
                            <template v-if="location.phone">
                                <dt>{{ $t('locations.phone') }}</dt>
                                <dd>
                                    <a v-if="location.phoneHref" :href="location.phoneHref">{{ location.phone }}</a>
                                    <template v-else>{{ location.phone }}</template>
                                </dd>
                            </template>
                            <template v-else-if="location.openingSoon">
                                <dt>{{ $t('locations.phone') }}</dt>
                                <dd>{{ $t('locations.phone_soon') }}</dd>
                            </template>
                            <template v-if="location.email">
                                <dt>{{ $t('locations.email') }}</dt>
                                <dd>
                                    <a :href="`mailto:${location.email}`">{{ location.email }}</a>
                                </dd>
                            </template>
                        </dl>
                    </aside>
                </div>
            </div>
        </section>
        <DemoBanner v-if="preview" />

        <nav class="fs-subnav" :aria-label="location.name">
            <div class="container-xxl">
                <ul>
                    <li>
                        <a href="#o-teretani">{{ $t('locations.section_story') }}</a>
                    </li>
                    <li>
                        <a href="#cene">{{ $t('locations.section_pricing') }}</a>
                    </li>
                    <li v-if="location.hasSchedule">
                        <a href="#raspored">{{ $t('locations.section_schedule') }}</a>
                    </li>
                    <li>
                        <a href="#galerija">{{ $t('locations.section_gallery') }}</a>
                    </li>
                    <li>
                        <a href="#upit">{{ $t('locations.section_contact') }}</a>
                    </li>
                </ul>
            </div>
        </nav>

        <section id="o-teretani" class="fs-section">
            <div class="container-xxl">
                <div class="fs-split fs-split--wide-text fs-split--top">
                    <div>
                        <p class="fs-kicker">{{ $t('locations.section_story') }}</p>
                        <div v-if="location.story" class="fs-prose" v-html="location.story"></div>
                    </div>
                    <div class="fs-sticky-aside">
                        <ArtFrame
                            v-if="heroImage"
                            :image="heroImage"
                            cut
                            sizes="(min-width: 992px) 40vw, 100vw"
                            class="mb-4"
                        />
                        <div class="fs-infocard">
                            <h2 class="fs-infocard__title">{{ $t('locations.section_amenities') }}</h2>
                            <ul v-if="location.amenities.length" class="fs-amenities">
                                <li v-for="item in location.amenities" :key="item">{{ item }}</li>
                            </ul>
                            <div class="fs-infocard__links">
                                <a href="#cene" class="fs-link-arrow">
                                    {{ $t('locations.section_pricing') }}
                                    <ArrowIcon class-name="" />
                                </a>
                                <a v-if="location.hasSchedule" href="#raspored" class="fs-link-arrow">
                                    {{ $t('locations.section_schedule') }}
                                    <ArrowIcon class-name="" />
                                </a>
                                <a href="#upit" class="fs-link-arrow">
                                    {{ $t('locations.section_contact') }}
                                    <ArrowIcon class-name="" />
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-if="location.highlights.length" class="mt-5 pt-lg-4">
                    <h2 class="h3 mb-4">{{ $t('locations.section_highlights') }}</h2>
                    <ul class="fs-highlights">
                        <li v-for="item in location.highlights" :key="item.title">
                            <h3>{{ item.title }}</h3>
                            <p>{{ item.text }}</p>
                        </li>
                    </ul>
                </div>
            </div>
        </section>

        <section id="cene" class="fs-section">
            <div class="container-xxl">
                <div class="row g-4 g-lg-5">
                    <div class="col-lg-4">
                        <p class="fs-kicker">{{ $t('locations.section_pricing') }}</p>
                        <h2>{{ $t('home.pricing_title') }}</h2>
                        <p v-if="hasDemoPrices" class="fs-note mt-4">{{ $t('pricing.demo_note') }}</p>
                        <p v-else class="text-soft mt-3">{{ $t('pricing.payment_note') }}</p>
                    </div>
                    <div class="col-lg-8">
                        <PriceList v-if="priceGroups.length" :groups="priceGroups" />
                        <p v-else class="fs-note">{{ $t('locations.no_pricing') }}</p>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="location.hasSchedule" id="raspored" class="fs-section fs-section--paper">
            <div class="container-xxl">
                <header class="fs-section__head fs-section__head--split">
                    <div>
                        <p class="fs-kicker">{{ $t('locations.section_schedule') }}</p>
                        <h2>{{ $t('schedule.this_week') }}</h2>
                    </div>
                    <div>
                        <p v-if="hasDemoSessions">{{ $t('schedule.demo_note') }}</p>
                        <Link :href="`${$url('schedule')}?location=${location.slug}`" class="fs-link-arrow">
                            {{ $t('home.upcoming_all') }}
                            <ArrowIcon class-name="" />
                        </Link>
                    </div>
                </header>
                <WeekSchedule hide-demo-badges :days="days" :sessions="sessions" :show-location="false">
                    <template #empty>
                        <p>{{ $t('locations.no_schedule_text') }}</p>
                        <a v-if="location.phoneHref" :href="location.phoneHref" class="fs-btn fs-btn--dark fs-btn--sm">
                            {{ $t('locations.call') }} {{ location.phone }}
                        </a>
                    </template>
                </WeekSchedule>
            </div>
        </section>

        <section id="galerija" class="fs-section">
            <div class="container-xxl">
                <p class="fs-kicker">{{ $t('locations.section_gallery') }}</p>
                <h2 class="mb-5">{{ location.name }}</h2>
                <template v-if="gallery.length">
                    <div class="fs-gallery fs-gallery--club">
                        <figure v-for="(item, index) in galleryTiles" :key="item.id">
                            <button
                                type="button"
                                class="fs-gallery__open"
                                aria-haspopup="dialog"
                                :aria-label="item.alt ? `${$t('gallery.open')}: ${item.alt}` : $t('gallery.open')"
                                @click="openPhoto(index, $event)"
                            >
                                <ArtFrame
                                    :image="{
                                        src: item.src,
                                        srcset: item.srcset,
                                        alt: item.alt,
                                        width: item.width,
                                        height: item.height,
                                    }"
                                    ratio="1 / 1"
                                />
                            </button>
                        </figure>
                    </div>
                    <Link :href="`${$url('gallery')}?location=${location.slug}`" class="fs-link-arrow mt-4">
                        {{ $t('locations.all_photos', { count: galleryTotal || gallery.length }) }}
                        <ArrowIcon class-name="" />
                    </Link>
                </template>
                <div v-else class="fs-gallery-soon">
                    <div class="fs-gallery-soon__frames" aria-hidden="true">
                        <span class="fs-gallery-soon__frame"></span>
                        <span class="fs-gallery-soon__frame"></span>
                        <span class="fs-gallery-soon__frame">
                            <img
                                src="/img/brand/monogram-white-640.webp"
                                alt=""
                                width="640"
                                height="231"
                                loading="lazy"
                            />
                        </span>
                    </div>
                    <div class="fs-gallery-soon__text">
                        <svg class="fs-gallery-soon__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path
                                d="M4 8.5A1.5 1.5 0 0 1 5.5 7h2.1l1.4-2h6l1.4 2h2.1A1.5 1.5 0 0 1 20 8.5v9a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 17.5z"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.5"
                                stroke-linejoin="round"
                            />
                            <circle cx="12" cy="12.5" r="3.5" fill="none" stroke="currentColor" stroke-width="1.5" />
                        </svg>
                        <h3>{{ $t('locations.gallery_soon_title') }}</h3>
                        <p>{{ $t('locations.no_gallery') }}</p>
                    </div>
                </div>
            </div>
        </section>

        <section id="upit" class="fs-section fs-section--paper">
            <div class="container-xxl">
                <div class="fs-contact">
                    <div class="fs-contact__intro">
                        <h2>{{ $t('locations.section_contact') }}</h2>
                        <ClubContactCards :location="location" />
                    </div>
                    <div class="fs-panel">
                        <ContactForm
                            :action="contactAction"
                            :locations="[
                                { id: location.id, slug: location.slug, name: location.name, demo: location.demo },
                            ]"
                            :default-location-id="location.id"
                            uid="loc"
                        />
                    </div>
                </div>
            </div>
        </section>

        <section v-if="others.length" class="fs-section">
            <div class="container-xxl">
                <h2 class="mb-5">{{ $t('locations.other_locations') }}</h2>
                <div class="fs-locations">
                    <LocationTile
                        v-for="(other, index) in others"
                        :key="other.id"
                        :location="other"
                        :index="index + 1"
                    />
                </div>
            </div>
        </section>
        <GalleryLightbox
            v-if="activePhoto !== null"
            :items="gallery"
            :index="activePhoto"
            @close="closePhoto"
            @change="activePhoto = $event"
        />
    </div>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import ArtFrame, { type ArtImage } from '@/components/public/ArtFrame.vue';
import GalleryLightbox from '@/components/content/GalleryLightbox.vue';
import ClubContactCards from '@/components/public/ClubContactCards.vue';
import ContactForm from '@/components/public/ContactForm.vue';
import DemoBanner from '@/components/public/DemoBanner.vue';
import LocationTile from '@/components/public/LocationTile.vue';
import MapLink from '@/components/public/MapLink.vue';
import PriceList from '@/components/public/PriceList.vue';
import WeekSchedule, { type DayColumn } from '@/components/public/WeekSchedule.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { addDays, dayMonth, isoWeekday, todayInBelgrade } from '@/lib/dates';
import type { LocationCard, LocationDetail, MediaItem, PriceGroup, SessionItem } from '@/types/content';

export default defineComponent({
    name: 'LocationShowPage',
    components: {
        Link,
        ArrowIcon,
        ArtFrame,
        ClubContactCards,
        ContactForm,
        GalleryLightbox,
        DemoBanner,
        LocationTile,
        MapLink,
        PriceList,
        WeekSchedule,
    },
    layout: PublicLayout,
    props: {
        location: { type: Object as PropType<LocationDetail>, required: true },
        priceGroups: { type: Array as PropType<PriceGroup[]>, default: () => [] },
        sessions: { type: Array as PropType<SessionItem[]>, default: () => [] },
        weekStart: { type: String, required: true },
        gallery: { type: Array as PropType<MediaItem[]>, default: () => [] },
        galleryTotal: { type: Number, default: 0 },
        others: { type: Array as PropType<LocationCard[]>, default: () => [] },
        preview: { type: Boolean, default: false },
    },
    data() {
        return {
            activePhoto: null as number | null,
            photoTrigger: null as HTMLElement | null,
        };
    },
    computed: {
        /** Twelve tiles (even rows in 2, 3 or 4 columns); the lightbox walks through every photo of the club. */
        galleryTiles(): MediaItem[] {
            return this.gallery.slice(0, 12);
        },
        days(): DayColumn[] {
            const today = todayInBelgrade();
            return Array.from({ length: 7 }, (_, index) => {
                const date = addDays(this.weekStart, index);
                const weekday = isoWeekday(date);
                return {
                    date,
                    weekday,
                    label: this.$t(`days.${weekday}`),
                    short: this.$t(`days_short.${weekday}`),
                    dayMonth: dayMonth(date),
                    today: date === today,
                };
            });
        },
        hasDemoPrices(): boolean {
            return this.priceGroups.some((group) => group.plans.some((plan) => plan.demo));
        },
        hasDemoSessions(): boolean {
            return this.sessions.some((session) => session.demo);
        },
        heroImage(): ArtImage | null {
            // The same photo as on the club's card.
            const photo = this.location.hero;
            return photo
                ? { src: photo.src, srcset: photo.srcset, alt: photo.alt, width: photo.width, height: photo.height }
                : null;
        },
        titleParts(): { brand: string; place: string } {
            // The brand sits in the small line above, so it is not repeated in the display word.
            const brand = 'Fit Sport';
            const name = this.location.name.trim();
            const place = name.toLowerCase().startsWith(brand.toLowerCase()) ? name.slice(brand.length).trim() : name;
            return { brand, place: place || name };
        },
        artVariant(): 'track' | 'lanes' | 'grid' {
            return this.location.accent === 'teal' ? 'lanes' : this.location.accent === 'ink' ? 'grid' : 'track';
        },
        artTone(): 'dark' | 'teal' | 'ink' {
            return this.location.accent === 'teal' ? 'teal' : this.location.accent === 'ink' ? 'ink' : 'dark';
        },
        contactAction(): string {
            return this.$url('contact');
        },
    },
    methods: {
        openPhoto(index: number, event?: Event): void {
            const target = event?.currentTarget;
            this.photoTrigger = target instanceof HTMLElement ? target : null;
            this.activePhoto = index;
        },
        closePhoto(): void {
            const trigger = this.photoTrigger;
            this.activePhoto = null;
            this.photoTrigger = null;
            this.$nextTick(() => trigger?.focus());
        },
    },
});
</script>
