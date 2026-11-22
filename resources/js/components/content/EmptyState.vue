<template>
    <div class="fs-empty">
        <div class="fs-empty__art" aria-hidden="true">
            <ArtFrame :variant="variant" :tone="tone" ratio="4 / 3" />
        </div>
        <div class="fs-empty__body">
            <p class="fs-empty__text">{{ text }}</p>
            <slot />
        </div>
    </div>
</template>

<script lang="ts">
import { defineComponent, type PropType } from 'vue';
import ArtFrame from '@/components/public/ArtFrame.vue';

/** Friendly empty state with a brand graphic, used when a listing has no published items. */
export default defineComponent({
    name: 'EmptyState',
    components: { ArtFrame },
    props: {
        text: { type: String, required: true },
        variant: { type: String as PropType<'monogram' | 'track' | 'lanes' | 'grid' | 'pulse'>, default: 'track' },
        tone: { type: String as PropType<'dark' | 'teal' | 'ink' | 'orange'>, default: 'dark' },
    },
});
</script>
