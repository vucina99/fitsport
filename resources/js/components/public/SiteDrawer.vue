<template>
    <div>
        <div
            class="fs-backdrop"
            :class="{ show: open }"
            aria-hidden="true"
            data-testid="drawer-backdrop"
            @click="close"
        ></div>
        <div
            id="fs-drawer"
            ref="panel"
            class="offcanvas offcanvas-end fs-drawer"
            :class="{ show: open }"
            role="dialog"
            aria-modal="true"
            :aria-hidden="open ? 'false' : 'true'"
            :aria-label="$t('main_navigation')"
            tabindex="-1"
            @keydown="onKeydown"
        >
            <div class="fs-drawer__inner">
                <div class="fs-drawer__top">
                    <Link :href="$url('home')" class="fs-logo" :aria-label="$t('home_link')" :tabindex="open ? 0 : -1">
                        <img
                            src="/img/brand/logo-negative-240.webp"
                            alt="Fit Sport"
                            width="79"
                            height="30"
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
                            <path d="M1 1l12 12M13 1 1 13" stroke="currentColor" stroke-width="2" />
                        </svg>
                    </button>
                </div>

                <div class="fs-drawer__body">
                    <nav class="fs-drawer__nav" :aria-label="$t('main_navigation')">
                        <div v-for="group in groups" :key="group.key" class="fs-navgroup">
                            <button
                                :id="`navgroup-${group.key}`"
                                type="button"
                                class="fs-navgroup__btn"
                                :aria-expanded="expanded === group.key ? 'true' : 'false'"
                                :aria-controls="`navpanel-${group.key}`"
                                :tabindex="open ? 0 : -1"
                                @click="toggleGroup(group.key)"
                            >
                                <span>{{ group.label }}</span>
                                <span class="fs-navgroup__chev" aria-hidden="true"></span>
                            </button>
                            <div
                                v-show="expanded === group.key"
                                :id="`navpanel-${group.key}`"
                                class="fs-navgroup__panel"
                                role="region"
                                :aria-labelledby="`navgroup-${group.key}`"
                            >
                                <ul class="fs-navlinks">
                                    <li v-for="link in group.links" :key="link.key">
                                        <Link
                                            :href="link.href"
                                            class="fs-navlink"
                                            :aria-current="link.active ? 'page' : undefined"
                                            :tabindex="open ? 0 : -1"
                                        >
                                            <span class="fs-navlink__label">
                                                {{ link.label }}
                                                <span v-if="link.badge" class="fs-demo-badge">{{ link.badge }}</span>
                                            </span>
                                            <span v-if="link.description" class="fs-navlink__desc">{{
                                                link.description
                                            }}</span>
                                        </Link>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </nav>

                    <aside class="fs-drawer__aside">
                        <div class="fs-drawer__card">
                            <h2>{{ $t('drawer.visit') }}</h2>
                            <p v-if="site.address">{{ site.address }}</p>
                            <p v-if="site.hoursSummary" class="tabular">{{ site.hoursSummary }}</p>
                            <p v-if="site.phone && site.phoneHref">
                                <a :href="site.phoneHref" :tabindex="open ? 0 : -1">{{ site.phone }}</a>
                            </p>
                            <p v-if="site.email">
                                <a :href="`mailto:${site.email}`" :tabindex="open ? 0 : -1">{{ site.email }}</a>
                            </p>
                        </div>
                        <Link :href="$url('contact')" class="fs-btn" :tabindex="open ? 0 : -1">
                            {{ $t('drawer.cta') }}
                            <ArrowIcon />
                        </Link>
                        <div class="fs-drawer__legal">
                            <Link :href="$url('privacy')" :tabindex="open ? 0 : -1">{{ $t('nav.privacy') }}</Link>
                            <Link :href="$url('cookies')" :tabindex="open ? 0 : -1">{{ $t('nav.cookies') }}</Link>
                            <Link :href="$url('terms')" :tabindex="open ? 0 : -1">{{ $t('nav.terms') }}</Link>
                        </div>
                    </aside>
                </div>
            </div>
        </div>
    </div>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent } from 'vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import LanguageSwitch from './LanguageSwitch.vue';
import type { NavGroup, SiteInfo } from '@/types/models';

const FOCUSABLE =
    'a[href], button:not([disabled]), input:not([disabled]), select, textarea, [tabindex]:not([tabindex="-1"])';

/**
 * Side drawer navigation. Uses Bootstrap's offcanvas markup and styles,
 * but the open state is owned by Vue (no Bootstrap JS), so there is a single
 * source of truth across Inertia page visits.
 */
export default defineComponent({
    name: 'SiteDrawer',
    components: { Link, LanguageSwitch, ArrowIcon },
    props: {
        open: { type: Boolean, required: true },
    },
    emits: ['close'],
    data() {
        return {
            expanded: '' as string,
        };
    },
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
                this.expanded = this.activeGroupKey();
                this.$nextTick(() => (this.$refs.closeButton as HTMLButtonElement | undefined)?.focus());
            }
        },
    },
    created() {
        this.expanded = this.activeGroupKey();
    },
    methods: {
        activeGroupKey(): string {
            const groups = this.$page.props.nav ?? [];
            return (groups.find((group) => group.active) ?? groups[0])?.key ?? '';
        },
        toggleGroup(key: string): void {
            const desktop =
                typeof window !== 'undefined' &&
                typeof window.matchMedia === 'function' &&
                window.matchMedia('(min-width: 992px)').matches;
            // On the two-pane desktop layout one group is always visible.
            this.expanded = this.expanded === key && !desktop ? '' : key;
        },
        close(): void {
            this.$emit('close');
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
