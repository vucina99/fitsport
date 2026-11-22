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
                <div v-if="locations.length" class="fs-locations">
                    <LocationTile
                        v-for="(location, index) in locations"
                        :key="location.id"
                        :location="location"
                        :index="index"
                    />
                </div>
                <p v-else class="fs-note">{{ $t('locations.empty') }}</p>

                <div v-if="page.body" class="fs-prose mt-5" v-html="page.body"></div>
            </div>
        </section>

        <section v-if="locations.length" class="fs-section fs-section--paper">
            <div class="container-xxl">
                <ol class="fs-rows">
                    <li v-for="(location, index) in locations" :key="location.id" class="fs-row">
                        <span class="fs-row__index">{{ String(index + 1).padStart(2, '0') }}</span>
                        <h2 class="fs-row__title">
                            <Link :href="location.href">{{ location.name }}</Link>
                            <span v-if="location.demo" class="fs-demo-badge ms-2">{{ $t('demo') }}</span>
                        </h2>
                        <p class="fs-row__text">
                            <template v-if="location.address">{{ location.address }}</template>
                            <template v-if="location.address && location.hoursSummary"><br /></template>
                            <span v-if="location.hoursSummary" class="tabular">{{ location.hoursSummary }}</span>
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
import { defineComponent, type PropType } from 'vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import CtaBand from '@/components/public/CtaBand.vue';
import LocationTile from '@/components/public/LocationTile.vue';
import PageHead from '@/components/public/PageHead.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { LocationCard, PagePayload } from '@/types/content';

export default defineComponent({
    name: 'LocationsPage',
    components: { Link, ArrowIcon, CtaBand, LocationTile, PageHead },
    layout: PublicLayout,
    props: {
        page: { type: Object as PropType<PagePayload>, required: true },
        locations: { type: Array as PropType<LocationCard[]>, default: () => [] },
    },
});
</script>
