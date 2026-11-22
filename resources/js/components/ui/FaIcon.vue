<template>
    <svg
        :class="className"
        :viewBox="`0 0 ${icon.icon[0]} ${icon.icon[1]}`"
        fill="currentColor"
        aria-hidden="true"
        focusable="false"
    >
        <path v-for="(d, index) in paths" :key="index" :d="d" />
    </svg>
</template>

<script lang="ts">
import type { IconDefinition } from '@fortawesome/free-brands-svg-icons';
import { defineComponent, type PropType } from 'vue';

/** Renders a Font Awesome icon definition as inline SVG, without the FA runtime or CSS. */
export default defineComponent({
    name: 'FaIcon',
    props: {
        icon: { type: Object as PropType<IconDefinition>, required: true },
        className: { type: String, default: 'fs-fa' },
    },
    computed: {
        paths(): string[] {
            const data = this.icon.icon[4];
            return Array.isArray(data) ? data : [data];
        },
    },
});
</script>
