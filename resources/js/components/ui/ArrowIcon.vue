<template>
    <svg :class="className" viewBox="0 0 18 12" fill="none" aria-hidden="true" focusable="false">
        <path
            :d="direction === 'left' ? 'M17 6H1M6 1 1 6l5 5' : 'M1 6h16M12 1l5 5-5 5'"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="square"
        />
    </svg>
</template>

<script lang="ts">
import { defineComponent, type PropType } from 'vue';

export default defineComponent({
    name: 'ArrowIcon',
    props: {
        direction: { type: String as PropType<'left' | 'right'>, default: 'right' },
        className: { type: String, default: 'fs-btn__arrow' },
    },
});
</script>
