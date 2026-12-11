<template>
    <Transition name="fs-appdialog">
        <div v-if="open" class="fs-appdialog">
            <div class="fs-appdialog__backdrop" aria-hidden="true" @click="close"></div>
            <div
                ref="dialog"
                class="fs-appdialog__panel"
                role="dialog"
                aria-modal="true"
                aria-labelledby="fs-appdialog-title"
                aria-describedby="fs-appdialog-text"
                tabindex="-1"
                @keydown="onKeydown"
            >
                <div class="fs-appdialog__head">
                    <h2 id="fs-appdialog-title">{{ $t('app.title') }}</h2>
                    <button ref="closeButton" type="button" class="fs-appdialog__close" @click="close">
                        <span class="visually-hidden">{{ $t('app.close') }}</span>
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
                <p id="fs-appdialog-text" class="fs-appdialog__text">{{ $t('app.text') }}</p>

                <h3 class="fs-appdialog__choose">{{ $t('app.choose') }}</h3>
                <StoreBadges />
                <p class="fs-appdialog__free">{{ $t('app.free') }}</p>
            </div>
        </div>
    </Transition>
</template>

<script lang="ts">
import { router } from '@inertiajs/vue3';
import { defineComponent } from 'vue';
import { OPEN_APP_EVENT } from '@/lib/app-download';
import StoreBadges from './StoreBadges.vue';

const FOCUSABLE = 'a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])';

/**
 * The GoFitness app dialog with the App Store and Google Play links. Mounted once
 * by the public layout and opened through openAppDownload(), so every trigger
 * (home hero, menu, One Pass page) shares it. Closed on the server, so SSR and
 * hydration always agree.
 */
export default defineComponent({
    name: 'AppDownloadDialog',
    components: { StoreBadges },
    data() {
        return {
            open: false,
            returnFocus: null as HTMLElement | null,
            removeNavigateListener: null as null | (() => void),
        };
    },
    watch: {
        open(value: boolean): void {
            document.documentElement.classList.toggle('is-scroll-locked', value);
        },
    },
    mounted() {
        window.addEventListener(OPEN_APP_EVENT, this.show);
        this.removeNavigateListener = router.on('navigate', () => {
            this.open = false;
        });
    },
    beforeUnmount() {
        window.removeEventListener(OPEN_APP_EVENT, this.show);
        this.removeNavigateListener?.();
        if (this.open) {
            document.documentElement.classList.remove('is-scroll-locked');
        }
    },
    methods: {
        show(): void {
            if (this.open) {
                return;
            }
            const active = document.activeElement;
            this.returnFocus = active instanceof HTMLElement && active !== document.body ? active : null;
            this.open = true;
            this.$nextTick(() => (this.$refs.closeButton as HTMLButtonElement | undefined)?.focus());
        },
        close(): void {
            if (!this.open) {
                return;
            }
            this.open = false;
            const target = this.returnFocus;
            this.returnFocus = null;
            this.$nextTick(() => target?.focus());
        },
        onKeydown(event: KeyboardEvent): void {
            if (event.key === 'Escape') {
                event.preventDefault();
                this.close();
            } else if (event.key === 'Tab') {
                this.trapFocus(event);
            }
        },
        trapFocus(event: KeyboardEvent): void {
            const dialog = this.$refs.dialog as HTMLElement | undefined;
            if (!dialog) {
                return;
            }
            const items = Array.from(dialog.querySelectorAll<HTMLElement>(FOCUSABLE));
            const first = items[0];
            const last = items[items.length - 1];
            if (!first || !last) {
                event.preventDefault();
                return;
            }
            const active = document.activeElement;
            if (event.shiftKey && (active === first || !dialog.contains(active))) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && (active === last || !dialog.contains(active))) {
                event.preventDefault();
                first.focus();
            }
        },
    },
});
</script>
