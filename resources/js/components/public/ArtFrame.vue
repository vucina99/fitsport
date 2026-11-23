<template>
    <figure class="fs-art" :class="{ 'fs-art--cut': cut, 'fs-art--brand': brand && !image }" :style="ratioStyle">
        <img
            v-if="image"
            :src="image.src"
            :srcset="image.srcset || undefined"
            :sizes="image.srcset ? sizes : undefined"
            :alt="image.alt"
            :width="image.width || undefined"
            :height="image.height || undefined"
            :loading="eager ? 'eager' : 'lazy'"
            :fetchpriority="eager ? 'high' : undefined"
            decoding="async"
        />
        <img
            v-else-if="brand"
            class="fs-art__brandmark"
            src="/img/brand/monogram-negative-1080.webp"
            alt=""
            width="1068"
            height="386"
            loading="lazy"
            decoding="async"
        />
        <img
            v-else
            class="fs-art__mark"
            src="/img/brand/monogram-white-640.webp"
            alt=""
            width="640"
            height="231"
            loading="lazy"
            decoding="async"
        />
        <figcaption v-if="caption" class="fs-art__caption">{{ caption }}</figcaption>
    </figure>
</template>

<script lang="ts">
import { defineComponent, type PropType } from 'vue';

export interface ArtImage {
    src: string;
    srcset?: string | null;
    alt: string;
    width?: number | null;
    height?: number | null;
}

/**
 * Image frame. Shows a real photo when one is approved in the CMS, otherwise a quiet
 * brand surface with the FS monogram. It never pretends to be a photo of a real venue.
 * `variant` and `tone` are kept for compatibility with existing callers.
 */
export default defineComponent({
    name: 'ArtFrame',
    props: {
        image: { type: Object as PropType<ArtImage | null>, default: null },
        variant: { type: String, default: 'monogram' },
        tone: { type: String, default: 'dark' },
        ratio: { type: String, default: '' },
        caption: { type: String, default: '' },
        cut: { type: Boolean, default: false },
        eager: { type: Boolean, default: false },
        sizes: { type: String, default: '(min-width: 992px) 50vw, 100vw' },
        /** Without a photo, show the full colour FS mark centred instead of the faint corner mark. */
        brand: { type: Boolean, default: false },
    },
    computed: {
        ratioStyle(): Record<string, string> | undefined {
            return this.ratio ? { '--art-ratio': this.ratio } : undefined;
        },
    },
});
</script>
