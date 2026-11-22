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
                <div class="fs-split fs-split--wide-text fs-approach">
                    <div>
                        <p class="fs-kicker">{{ $t('about.approach_kicker') }}</p>
                        <h2>{{ $t('about.approach_title') }}</h2>
                    </div>
                    <ul class="fs-values">
                        <li v-for="value in values" :key="value.title">
                            <strong>{{ value.title }}</strong>
                            <span>{{ value.text }}</span>
                        </li>
                    </ul>
                </div>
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

export default defineComponent({
    name: 'AboutPage',
    components: { Link, ArrowIcon, ArtFrame, CtaBand, LocationTile, PageHead },
    layout: PublicLayout,
    props: {
        page: { type: Object as PropType<PagePayload>, required: true },
        locations: { type: Array as PropType<LocationCard[]>, default: () => [] },
    },
    computed: {
        /** Built from the same approved UI facts the home page uses, so nothing new is claimed here. */
        values(): { title: string; text: string }[] {
            return [
                { title: this.$t('home.facts_equipment'), text: this.$t('home.facts_equipment_sub') },
                { title: this.$t('nav.trainings'), text: this.$t('nav_desc.trainings') },
                { title: this.$t('home.pricing_title'), text: this.$t('nav_desc.pricing') },
                { title: this.$t('home.facts_parking'), text: this.$t('home.facts_parking_sub') },
            ];
        },
    },
});
</script>
