<template>
    <div class="fs-site">
        <SeoHead />
        <a class="skip-link" href="#main">{{ $t('skip_to_content') }}</a>
        <SiteHeader ref="header" :menu-open="menuOpen" @toggle-menu="toggleMenu" />
        <div ref="page" class="fs-page" :inert="menuOpen || undefined">
            <main id="main" class="fs-main" tabindex="-1">
                <slot />
            </main>
            <SiteFooter />
        </div>
        <SiteDrawer :open="menuOpen" @close="closeMenu" />
        <AppDownloadDialog />
        <CookieConsent :inert="menuOpen || undefined" />
    </div>
</template>

<script lang="ts">
import { router } from '@inertiajs/vue3';
import { defineComponent } from 'vue';
import AppDownloadDialog from '@/components/public/AppDownloadDialog.vue';
import CookieConsent from '@/components/public/CookieConsent.vue';
import SeoHead from '@/components/public/SeoHead.vue';
import SiteDrawer from '@/components/public/SiteDrawer.vue';
import SiteFooter from '@/components/public/SiteFooter.vue';
import SiteHeader from '@/components/public/SiteHeader.vue';

/**
 * Persistent public layout. Owns the drawer state, body scroll lock and
 * focus restoration so they survive Inertia page visits.
 */
export default defineComponent({
    name: 'PublicLayout',
    components: { SeoHead, SiteHeader, SiteDrawer, SiteFooter, AppDownloadDialog, CookieConsent },
    data() {
        return {
            menuOpen: false,
            removeNavigateListener: null as null | (() => void),
        };
    },
    watch: {
        menuOpen(open: boolean) {
            this.lockScroll(open);
            if (!open) {
                this.$nextTick(() => (this.$refs.header as { focusToggle?: () => void } | undefined)?.focusToggle?.());
            }
        },
    },
    mounted() {
        this.removeNavigateListener = router.on('navigate', () => {
            this.menuOpen = false;
        });
    },
    beforeUnmount() {
        this.removeNavigateListener?.();
        this.lockScroll(false);
    },
    methods: {
        toggleMenu(): void {
            this.menuOpen = !this.menuOpen;
        },
        closeMenu(): void {
            this.menuOpen = false;
        },
        lockScroll(lock: boolean): void {
            const root = document.documentElement;
            if (lock) {
                const scrollbar = window.innerWidth - root.clientWidth;
                root.style.setProperty('padding-right', scrollbar > 0 ? `${scrollbar}px` : '');
                root.classList.add('is-scroll-locked');
            } else {
                root.classList.remove('is-scroll-locked');
                root.style.removeProperty('padding-right');
            }
        },
    },
});
</script>
