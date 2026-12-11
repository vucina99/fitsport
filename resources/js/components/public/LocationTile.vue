<template>
    <article class="fs-loc" :data-accent="location.accent">
        <div v-if="artImage" class="fs-loc__art" aria-hidden="true">
            <ArtFrame :image="artImage" />
        </div>
        <img
            v-else
            class="fs-loc__mark"
            src="/img/brand/monogram-white-640.webp"
            alt=""
            width="640"
            height="231"
            loading="lazy"
        />
        <div class="fs-loc__top">
            <span v-if="location.hoursSummary && !sharedHours" class="tabular">{{ location.hoursSummary }}</span>
            <span v-else></span>
            <span v-if="location.demo" class="fs-demo-badge">{{ $t('demo') }}</span>
            <span v-if="location.openingSoon" class="fs-soon-badge">{{ $t('locations.opening_soon') }}</span>
        </div>
        <div class="fs-loc__body">
            <h3>{{ location.name }}</h3>
            <p v-if="location.tagline">{{ location.tagline }}</p>
            <Link :href="location.href" class="fs-link-arrow stretched">
                {{ $t('locations.open') }}
                <!-- club name in the anchor so the link text describes its target, not only the card -->
                <span class="visually-hidden">: {{ location.name }}</span>
                <ArrowIcon class-name="" />
            </Link>
        </div>
    </article>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import ArtFrame, { type ArtImage } from './ArtFrame.vue';
import type { LocationCard } from '@/types/content';

export default defineComponent({
    name: 'LocationTile',
    components: { Link, ArrowIcon, ArtFrame },
    props: {
        location: { type: Object as PropType<LocationCard>, required: true },
        index: { type: Number, default: 0 },
    },
    computed: {
        /** Hours shared by every club are shown once elsewhere, not repeated here. */
        sharedHours(): string | null {
            return this.$page.props.site?.sharedHours ?? null;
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
