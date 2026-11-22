<template>
    <nav class="fs-mobile-cta" :class="{ 'is-visible': visible }" :aria-label="$t('menu')">
        <Link :href="$url('pricing')">{{ $t('mobile_cta.pricing') }}</Link>
        <Link :href="$url('schedule')">{{ $t('mobile_cta.schedule') }}</Link>
        <a v-if="site.phoneHref" :href="site.phoneHref">{{ $t('mobile_cta.call') }}</a>
    </nav>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent } from 'vue';
import type { SiteInfo } from '@/types/models';

/** Small contextual action bar on phones, shown after the first screen so it never covers the hero. */
export default defineComponent({
    name: 'MobileCta',
    components: { Link },
    data() {
        return { visible: false };
    },
    computed: {
        site(): SiteInfo {
            return this.$page.props.site;
        },
    },
    mounted() {
        this.onScroll();
        window.addEventListener('scroll', this.onScroll, { passive: true });
    },
    beforeUnmount() {
        window.removeEventListener('scroll', this.onScroll);
    },
    methods: {
        onScroll(): void {
            const nearBottom = window.innerHeight + window.scrollY > document.body.scrollHeight - 320;
            this.visible = window.scrollY > window.innerHeight * 0.7 && !nearBottom;
        },
    },
});
</script>
