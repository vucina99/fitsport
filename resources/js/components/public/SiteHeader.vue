<template>
    <header class="fs-header" :class="{ 'is-solid': solid || menuOpen, 'is-hidden': hidden && !menuOpen }">
        <div class="container-xxl fs-header__bar">
            <Link :href="$url('home')" class="fs-logo" :aria-label="$t('home_link')">
                <img
                    src="/img/brand/logo-negative-240.webp"
                    alt="Fit Sport"
                    width="104"
                    height="40"
                    fetchpriority="high"
                />
            </Link>
            <div class="fs-header__actions">
                <Link :href="$url('pricing')" class="fs-btn fs-btn--sm fs-header__cta">
                    {{ $t('header.cta') }}
                </Link>
                <LanguageSwitch extra-class="fs-lang--header" />
                <button
                    ref="toggle"
                    type="button"
                    class="fs-menu-btn"
                    aria-controls="fs-drawer"
                    :aria-expanded="menuOpen ? 'true' : 'false'"
                    :aria-label="$t('open_menu')"
                    @click="$emit('toggle-menu')"
                >
                    <span>{{ $t('menu') }}</span>
                    <span class="fs-menu-btn__icon" aria-hidden="true"><span></span><span></span></span>
                </button>
            </div>
        </div>
    </header>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent } from 'vue';
import LanguageSwitch from './LanguageSwitch.vue';

export default defineComponent({
    name: 'SiteHeader',
    components: { Link, LanguageSwitch },
    props: {
        menuOpen: { type: Boolean, default: false },
    },
    emits: ['toggle-menu'],
    data() {
        return {
            solid: false,
            hidden: false,
            lastY: 0,
            ticking: false,
        };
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
            if (this.ticking) {
                return;
            }
            this.ticking = true;
            window.requestAnimationFrame(() => {
                const y = window.scrollY;
                this.solid = y > 24;
                // hide while scrolling down a long page, reveal on any upward scroll
                this.hidden = y > 480 && y > this.lastY + 4;
                if (y < this.lastY - 4 || y <= 480) {
                    this.hidden = false;
                }
                this.lastY = y;
                this.ticking = false;
            });
        },
        focusToggle(): void {
            (this.$refs.toggle as HTMLButtonElement | undefined)?.focus();
        },
    },
});
</script>
