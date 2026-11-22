<template>
    <div
        id="fs-drawer"
        ref="panel"
        class="fs-drawer"
        :class="{ 'is-open': open }"
        role="dialog"
        aria-modal="true"
        :aria-hidden="open ? 'false' : 'true'"
        :aria-label="$t('main_navigation')"
        tabindex="-1"
        @keydown="onKeydown"
    >
        <div class="fs-drawer__top">
            <div class="container-xxl">
                <Link :href="$url('home')" class="fs-logo" :aria-label="$t('home_link')" :tabindex="open ? 0 : -1">
                    <img
                        src="/img/brand/logo-negative-480.webp"
                        alt="Fit Sport"
                        width="144"
                        height="55"
                        loading="lazy"
                    />
                </Link>
                <LanguageSwitch />
                <button
                    ref="closeButton"
                    type="button"
                    class="fs-drawer__close"
                    :aria-label="$t('close_menu')"
                    :tabindex="open ? 0 : -1"
                    @click="close"
                >
                    <span>{{ $t('close') }}</span>
                    <svg viewBox="0 0 14 14" aria-hidden="true" focusable="false">
                        <path
                            d="M1 1l12 12M13 1 1 13"
                            stroke="currentColor"
                            stroke-width="1.75"
                            stroke-linecap="round"
                        />
                    </svg>
                </button>
            </div>
        </div>

        <div class="fs-drawer__scroll">
            <div class="container-xxl fs-drawer__body">
                <nav class="fs-drawer__nav" :aria-label="$t('main_navigation')">
                    <section
                        v-for="group in groups"
                        :key="group.key"
                        class="fs-navgroup"
                        :aria-labelledby="`navgroup-${group.key}`"
                    >
                        <h2 :id="`navgroup-${group.key}`" class="fs-navgroup__title">{{ group.label }}</h2>
                        <ul :id="`navpanel-${group.key}`" class="fs-navlinks">
                            <li v-for="link in group.links" :key="link.key">
                                <Link
                                    :href="link.href"
                                    class="fs-navlink"
                                    :aria-current="link.active ? 'page' : undefined"
                                    :tabindex="open ? 0 : -1"
                                >
                                    <span>{{ link.label }}</span>
                                    <span v-if="link.badge" class="fs-demo-badge">{{ link.badge }}</span>
                                    <ArrowIcon class-name="fs-navlink__arrow" />
                                </Link>
                            </li>
                        </ul>
                    </section>
                </nav>

                <aside class="fs-drawer__aside">
                    <div class="fs-drawer__card">
                        <h2>{{ $t('locations.all_clubs') }}</h2>
                        <ClubList :tabindex="open ? 0 : -1" />
                    </div>
                    <Link :href="$url('contact')" class="fs-btn" :tabindex="open ? 0 : -1">
                        {{ $t('drawer.cta') }}
                        <ArrowIcon />
                    </Link>
                    <div class="fs-drawer__legal">
                        <Link :href="$url('privacy')" :tabindex="open ? 0 : -1">{{ $t('nav.privacy') }}</Link>
                        <Link :href="$url('cookies')" :tabindex="open ? 0 : -1">{{ $t('nav.cookies') }}</Link>
                        <button
                            type="button"
                            class="fs-linkbtn"
                            aria-haspopup="dialog"
                            :tabindex="open ? 0 : -1"
                            @click="openCookieSettings"
                        >
                            {{ $t('consent.open_settings') }}
                        </button>
                    </div>
                </aside>
            </div>
        </div>
    </div>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent } from 'vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import { openCookieSettings } from '@/lib/consent';
import ClubList from './ClubList.vue';
import LanguageSwitch from './LanguageSwitch.vue';
import type { NavGroup, SiteInfo } from '@/types/models';

const FOCUSABLE =
    'a[href], button:not([disabled]), input:not([disabled]), select, textarea, [tabindex]:not([tabindex="-1"])';

/**
 * Full screen menu. Every group is visible at once (no accordions, no numbering),
 * with focus trap, Escape to close and focus restored by the layout.
 */
export default defineComponent({
    name: 'SiteDrawer',
    components: { Link, LanguageSwitch, ArrowIcon, ClubList },
    props: {
        open: { type: Boolean, required: true },
    },
    emits: ['close'],
    computed: {
        groups(): NavGroup[] {
            return this.$page.props.nav ?? [];
        },
        site(): SiteInfo {
            return this.$page.props.site;
        },
    },
    watch: {
        open(value: boolean) {
            if (value) {
                this.$nextTick(() => (this.$refs.closeButton as HTMLButtonElement | undefined)?.focus());
            }
        },
    },
    methods: {
        close(): void {
            this.$emit('close');
        },
        /**
         * Close the menu first; the layout then returns focus to the menu button,
         * which becomes the place focus goes back to when the cookie dialog closes.
         */
        openCookieSettings(): void {
            this.close();
            window.setTimeout(openCookieSettings, 0);
        },
        onKeydown(event: KeyboardEvent): void {
            if (!this.open) {
                return;
            }
            if (event.key === 'Escape') {
                event.preventDefault();
                this.close();
                return;
            }
            if (event.key === 'Tab') {
                this.trapFocus(event);
            }
        },
        trapFocus(event: KeyboardEvent): void {
            const panel = this.$refs.panel as HTMLElement | undefined;
            if (!panel) {
                return;
            }
            const items = Array.from(panel.querySelectorAll<HTMLElement>(FOCUSABLE)).filter(
                (element) => element.offsetParent !== null,
            );
            const first = items[0];
            const last = items[items.length - 1];
            if (!first || !last) {
                return;
            }
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        },
    },
});
</script>
