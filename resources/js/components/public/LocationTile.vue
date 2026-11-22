<template>
    <article class="fs-loc">
        <div class="fs-loc__art" aria-hidden="true">
            <ArtFrame :image="artImage" :variant="variant" :tone="tone" />
        </div>
        <div class="fs-loc__top">
            <span>{{ String(index + 1).padStart(2, '0') }}</span>
            <span v-if="location.demo" class="fs-demo-badge">{{ $t('demo') }}</span>
            <span v-else-if="location.hoursSummary" class="tabular">{{ location.hoursSummary }}</span>
        </div>
        <h3>{{ location.name }}</h3>
        <p v-if="location.tagline">{{ location.tagline }}</p>
        <Link :href="location.href" class="fs-link-arrow stretched">
            {{ $t('locations.open') }}
            <ArrowIcon class-name="" />
        </Link>
    </article>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import ArtFrame, { type ArtImage } from './ArtFrame.vue';
import type { LocationCard } from '@/types/content';

const VARIANTS = ['track', 'lanes', 'grid'] as const;

export default defineComponent({
    name: 'LocationTile',
    components: { Link, ArrowIcon, ArtFrame },
    props: {
        location: { type: Object as PropType<LocationCard>, required: true },
        index: { type: Number, default: 0 },
    },
    computed: {
        variant(): (typeof VARIANTS)[number] {
            // Same art per club on every page (matches the location page): the accent decides.
            const byAccent: Record<string, (typeof VARIANTS)[number]> = { orange: 'track', teal: 'lanes', ink: 'grid' };
            return byAccent[this.location.accent] ?? VARIANTS[this.index % VARIANTS.length] ?? 'track';
        },
        tone(): 'dark' | 'teal' | 'ink' {
            return this.location.accent === 'teal' ? 'teal' : this.location.accent === 'ink' ? 'ink' : 'dark';
        },
        artImage(): ArtImage | null {
            const hero = this.location.hero;
            return hero
                ? { src: hero.src, srcset: hero.srcset, alt: '', width: hero.width, height: hero.height }
                : null;
        },
    },
});
</script>
