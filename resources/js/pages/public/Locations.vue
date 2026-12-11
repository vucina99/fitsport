<template>
    <div>
        <PageHead
            :title="page.title"
            :lead="page.lead || ''"
            :kicker="$t('nav_group.locations')"
            :crumbs="[{ label: page.title }]"
        />

        <section class="fs-section">
            <div class="container-xxl">
                <p v-if="sharedHours && locations.length" class="fs-hoursline">
                    <FaIcon :icon="clockIcon" />
                    <span
                        ><strong>{{ $t('footer.hours') }}</strong> {{ sharedHours
                        }}<span class="fs-hoursline__sep" aria-hidden="true"> · </span>
                        <span class="fs-hoursline__note">{{ $t('footer.hours_all') }}</span></span
                    >
                </p>
                <div v-if="locations.length" class="fs-locations">
                    <LocationTile v-for="location in locations" :key="location.id" :location="location" />
                </div>
                <p v-else class="fs-note">{{ $t('locations.empty') }}</p>

                <div v-if="page.body" class="fs-prose mt-5" v-html="page.body"></div>
            </div>
        </section>

        <section v-if="locations.length" class="fs-section fs-section--paper">
            <div class="container-xxl">
                <ol class="fs-rows">
                    <li v-for="location in locations" :key="location.id" class="fs-row fs-row--club">
                        <h2 class="fs-row__title">
                            <Link :href="location.href">{{ location.name }}</Link>
                            <span v-if="location.demo" class="fs-demo-badge ms-2">{{ $t('demo') }}</span>
                            <span v-if="location.openingSoon" class="fs-soon-badge ms-2">{{
                                $t('locations.opening_soon')
                            }}</span>
                        </h2>
                        <p class="fs-row__text">
                            <MapLink v-if="location.address" :href="location.mapsHref" :address="location.address" />
                            <template v-if="location.address && location.hoursSummary && !sharedHours"><br /></template>
                            <span v-if="location.hoursSummary && !sharedHours" class="tabular">{{
                                location.hoursSummary
                            }}</span>
                        </p>
                        <span class="fs-row__meta">
                            <ArrowIcon class-name="fs-finder__arrow" />
                        </span>
                    </li>
                </ol>
            </div>
        </section>

        <CtaBand />
    </div>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { faClock } from '@fortawesome/free-regular-svg-icons';
import { defineComponent, type PropType } from 'vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import FaIcon from '@/components/ui/FaIcon.vue';
import CtaBand from '@/components/public/CtaBand.vue';
import LocationTile from '@/components/public/LocationTile.vue';
import MapLink from '@/components/public/MapLink.vue';
import PageHead from '@/components/public/PageHead.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { LocationCard, PagePayload } from '@/types/content';

export default defineComponent({
    name: 'LocationsPage',
    components: { Link, ArrowIcon, CtaBand, FaIcon, LocationTile, MapLink, PageHead },
    layout: PublicLayout,
    props: {
        page: { type: Object as PropType<PagePayload>, required: true },
        locations: { type: Array as PropType<LocationCard[]>, default: () => [] },
    },
    data() {
        return { clockIcon: faClock };
    },
    computed: {
        /** Hours shared by every club are shown once elsewhere, not repeated here. */
        sharedHours(): string | null {
            return this.$page.props.site?.sharedHours ?? null;
        },
    },
});
</script>
