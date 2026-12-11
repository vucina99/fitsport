<template>
    <ul class="fs-clubs" :class="`fs-clubs--${variant}`">
        <li v-for="club in clubs" :key="club.slug" class="fs-club">
            <div class="fs-club__head">
                <Link :href="club.href" class="fs-club__name" :tabindex="tabindex">Fit Sport {{ club.name }}</Link>
                <span v-if="club.demo" class="fs-demo-badge">{{ $t('demo') }}</span>
                <span v-if="club.openingSoon" class="fs-soon-badge">{{ $t('locations.opening_soon') }}</span>
            </div>
            <p v-if="club.address" class="fs-club__line">
                <MapLink :href="club.mapsHref" :address="club.address" :tabindex="tabindex" />
            </p>
            <p v-if="club.hoursSummary && !sharedHours" class="fs-club__line tabular">{{ club.hoursSummary }}</p>
            <p v-if="!club.address && !club.phone" class="fs-club__line fs-club__soon">
                {{ $t('locations.details_soon') }}
            </p>
            <p v-else-if="!club.phone && club.openingSoon" class="fs-club__line fs-club__soon">
                {{ $t('locations.phone_soon_line') }}
            </p>
            <a v-if="club.phone && club.phoneHref" :href="club.phoneHref" class="fs-club__phone" :tabindex="tabindex">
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
                        d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"
                    />
                </svg>
                {{ club.phone }}
            </a>
        </li>
    </ul>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import MapLink from './MapLink.vue';
import type { SiteLocation } from '@/types/models';

/** Every club with its own address (a Google Maps link) and phone; hours only when the clubs differ. */
export default defineComponent({
    name: 'ClubList',
    components: { Link, MapLink },
    props: {
        variant: { type: String as PropType<'dark' | 'light'>, default: 'dark' },
        tabindex: { type: Number as PropType<number | undefined>, default: undefined },
    },
    computed: {
        /** Hours shared by every club are shown once elsewhere, not repeated here. */
        sharedHours(): string | null {
            return this.$page.props.site?.sharedHours ?? null;
        },
        clubs(): SiteLocation[] {
            return this.$page.props.site?.locations ?? [];
        },
    },
});
</script>
