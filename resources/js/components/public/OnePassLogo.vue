<template>
    <img
        class="fs-onepass-logo"
        :src="tone === 'dark' ? '/img/onepass/one-pass-dark.svg' : '/img/onepass/one-pass-light.svg'"
        :alt="decorative ? '' : alt"
        :aria-hidden="decorative ? 'true' : undefined"
        width="539"
        height="84"
        :loading="eager ? 'eager' : 'lazy'"
        decoding="async"
    />
</template>

<script lang="ts">
import { defineComponent, type PropType } from 'vue';

/**
 * The One Pass badge, cut from the owner's brand presentation without redrawing.
 * "dark" is the version for dark backgrounds (white ONE), "light" for light ones.
 */
export default defineComponent({
    name: 'OnePassLogo',
    props: {
        tone: { type: String as PropType<'dark' | 'light'>, default: 'dark' },
        alt: { type: String, default: 'Fit Sport One Pass' },
        /** Next to a visible "One Pass" text the badge is decoration only. */
        decorative: { type: Boolean, default: false },
        eager: { type: Boolean, default: false },
    },
});
</script>
