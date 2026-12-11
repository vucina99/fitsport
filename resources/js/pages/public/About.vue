<template>
    <div>
        <PageHead
            class="fs-pagehead--content"
            :title="page.title"
            :lead="page.lead || ''"
            :crumbs="[{ label: page.title }]"
        />

        <section class="fs-section">
            <div class="container-xxl">
                <div class="fs-story">
                    <div class="fs-story__art" aria-hidden="true">
                        <ArtFrame variant="monogram" tone="ink" ratio="4 / 5" cut />
                        <span class="fs-story__place">Pančevo</span>
                    </div>
                    <div class="fs-story__text">
                        <p class="fs-kicker">{{ $t('about.story_kicker') }}</p>
                        <div v-if="page.body" class="fs-prose" v-html="page.body"></div>
                        <p v-else class="fs-story__fallback">{{ $t('footer.tagline') }}</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="fs-section fs-section--paper">
            <div class="container-xxl">
                <header class="fs-section__head">
                    <p class="fs-kicker">{{ $t('about.approach_kicker') }}</p>
                    <h2>{{ $t('about.approach_title') }}</h2>
                </header>
                <ul class="fs-clubfacts">
                    <li v-for="fact in facts" :key="fact.label" class="fs-clubfact">
                        <p class="fs-clubfact__label">{{ fact.label }}</p>
                        <p class="fs-clubfact__value">{{ fact.value }}</p>
                        <p class="fs-clubfact__text">{{ fact.text }}</p>
                        <Link :href="fact.href" class="fs-link-arrow fs-clubfact__link">
                            {{ fact.link }}
                            <ArrowIcon class-name="" />
                        </Link>
                    </li>
                </ul>
            </div>
        </section>

        <section v-if="locations.length" class="fs-section">
            <div class="container-xxl">
                <header class="fs-section__head fs-section__head--split">
                    <div>
                        <p class="fs-kicker">{{ $t('home.locations_kicker') }}</p>
                        <h2>{{ $t('home.locations_title') }}</h2>
                    </div>
                    <div>
                        <Link :href="$url('locations')" class="fs-link-arrow">
                            {{ $t('nav.locations') }}
                            <ArrowIcon class-name="" />
                        </Link>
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

        <CtaBand />
    </div>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import ArtFrame from '@/components/public/ArtFrame.vue';
import CtaBand from '@/components/public/CtaBand.vue';
import LocationTile from '@/components/public/LocationTile.vue';
import PageHead from '@/components/public/PageHead.vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { LocationCard, PagePayload } from '@/types/content';

interface ClubFact {
    label: string;
    value: string;
    text: string;
    link: string;
    href: string;
}

export default defineComponent({
    name: 'AboutPage',
    components: { Link, ArrowIcon, ArtFrame, CtaBand, LocationTile, PageHead },
    layout: PublicLayout,
    props: {
        page: { type: Object as PropType<PagePayload>, required: true },
        locations: { type: Array as PropType<LocationCard[]>, default: () => [] },
        onePassSaving: { type: Number, default: 0 },
    },
    computed: {
        /** Facts the owner confirmed; the saving and the hours come from resources/content, so they follow any change there. */
        facts(): ClubFact[] {
            const facts: ClubFact[] = [
                {
                    label: this.$t('about.club_equipment'),
                    value: this.$t('about.club_equipment_value'),
                    text: this.$t('about.club_equipment_text'),
                    link: this.$t('about.club_equipment_link'),
                    href: this.$url('equipment'),
                },
                {
                    label: this.$t('about.club_classes'),
                    value: this.$t('about.club_classes_value'),
                    text: this.$t('about.club_classes_text'),
                    link: this.$t('about.club_classes_link'),
                    href: this.$url('schedule'),
                },
                {
                    label: 'Fit Sport One Pass',
                    value: this.onePassSaving
                        ? this.$t('about.club_onepass_value', { percent: this.onePassSaving })
                        : this.$t('about.club_onepass_value_plain'),
                    text: this.$t('about.club_onepass_text'),
                    link: this.$t('about.club_onepass_link'),
                    href: this.$url('one-pass'),
                },
            ];
            const hours = this.$page.props.site.sharedHours;
            if (hours) {
                facts.push({
                    label: this.$t('about.club_hours'),
                    value: hours,
                    text: this.$t('about.club_hours_text'),
                    link: this.$t('about.club_hours_link'),
                    href: this.$url('locations'),
                });
            }

            return facts;
        },
    },
});
</script>
