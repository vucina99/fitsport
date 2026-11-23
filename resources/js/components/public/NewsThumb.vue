<template>
    <span class="fs-newsthumb" :class="{ 'fs-newsthumb--brand': !cover }">
        <img
            v-if="cover"
            :src="cover.src"
            :srcset="cover.srcset || undefined"
            :sizes="cover.srcset ? sizes : undefined"
            :alt="cover.alt || ''"
            :width="cover.width || undefined"
            :height="cover.height || undefined"
            :loading="eager ? 'eager' : 'lazy'"
            decoding="async"
        />
        <img
            v-else
            class="fs-newsthumb__mark"
            src="/img/brand/monogram-negative-1080.webp"
            alt=""
            width="1068"
            height="386"
            loading="lazy"
            decoding="async"
        />
    </span>
</template>

<script lang="ts">
import { defineComponent, type PropType } from 'vue';
import type { MediaItem } from '@/types/content';

/**
 * Small, quiet picture for a notice. Posts without a photo get the brand tile
 * (FS mark on the dark brand gradient), so every notice looks finished.
 */
export default defineComponent({
    name: 'NewsThumb',
    props: {
        cover: { type: Object as PropType<MediaItem | null>, default: null },
        sizes: { type: String, default: '160px' },
        eager: { type: Boolean, default: false },
    },
});
</script>
