<template>
    <div class="fs-consent-root">
        <template v-if="ready">
            <Transition name="fs-consent">
                <section
                    v-show="showBanner"
                    class="fs-consent"
                    role="region"
                    aria-labelledby="fs-consent-title"
                    aria-describedby="fs-consent-text"
                >
                    <div class="fs-consent__inner container-xxl">
                        <div class="fs-consent__copy">
                            <h2 id="fs-consent-title" class="fs-consent__title">{{ $t('consent.title') }}</h2>
                            <p id="fs-consent-text" class="fs-consent__text">{{ $t('consent.text') }}</p>
                            <p class="fs-consent__links">
                                <Link :href="$url('cookies')" class="fs-consent__link">{{
                                    $t('consent.policy_link')
                                }}</Link>
                                <span class="fs-consent__sep" aria-hidden="true">·</span>
                                <button
                                    type="button"
                                    class="fs-consent__link"
                                    data-consent="settings"
                                    aria-haspopup="dialog"
                                    aria-controls="fs-consent-dialog"
                                    :aria-expanded="settingsOpen ? 'true' : 'false'"
                                    @click="openSettings"
                                >
                                    {{ $t('consent.settings') }}
                                </button>
                            </p>
                        </div>
                        <div class="fs-consent__actions">
                            <button type="button" class="fs-consent__btn" data-consent="reject" @click="rejectAll">
                                {{ $t('consent.reject') }}
                            </button>
                            <button type="button" class="fs-consent__btn" data-consent="accept" @click="acceptAll">
                                {{ $t('consent.accept_all') }}
                            </button>
                        </div>
                    </div>
                </section>
            </Transition>

            <Transition name="fs-consent-dialog">
                <div v-if="settingsOpen" class="fs-consent-dialog">
                    <div class="fs-consent-dialog__backdrop" aria-hidden="true" @click="closeSettings"></div>
                    <div
                        id="fs-consent-dialog"
                        ref="dialog"
                        class="fs-consent-dialog__panel"
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="fs-consent-dialog-title"
                        aria-describedby="fs-consent-dialog-intro"
                        tabindex="-1"
                        @keydown="onDialogKeydown"
                    >
                        <div class="fs-consent-dialog__head">
                            <h2 id="fs-consent-dialog-title">{{ $t('consent.dialog_title') }}</h2>
                            <button
                                type="button"
                                class="fs-consent-dialog__close"
                                :aria-label="$t('consent.close')"
                                @click="closeSettings"
                            >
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
                        <p id="fs-consent-dialog-intro" class="fs-consent-dialog__intro">
                            {{ $t('consent.dialog_intro') }}
                            <Link :href="$url('cookies')" @click="closeSettings">{{ $t('consent.policy_link') }}</Link>
                        </p>

                        <ul class="fs-consent-cats">
                            <li v-for="category in categories" :key="category.key" class="fs-consent-cat">
                                <div class="fs-consent-cat__text">
                                    <label :for="`fs-consent-${category.key}`" class="fs-consent-cat__name">
                                        {{ $t(`consent.${category.key}`) }}
                                    </label>
                                    <p :id="`fs-consent-${category.key}-desc`">
                                        {{ $t(`consent.${category.key}_desc`) }}
                                    </p>
                                </div>
                                <div class="fs-consent-cat__control">
                                    <span v-if="category.locked" class="fs-consent-cat__locked">
                                        {{ $t('consent.always_on') }}
                                    </span>
                                    <input
                                        :id="`fs-consent-${category.key}`"
                                        type="checkbox"
                                        role="switch"
                                        class="fs-consent-switch"
                                        :checked="category.checked"
                                        :disabled="category.locked"
                                        :aria-describedby="`fs-consent-${category.key}-desc`"
                                        :data-category="category.key"
                                        @change="onToggle(category.key, $event)"
                                    />
                                </div>
                            </li>
                        </ul>

                        <div class="fs-consent-dialog__actions">
                            <button type="button" class="fs-consent__btn fs-consent__btn--quiet" @click="rejectAll">
                                {{ $t('consent.reject_all') }}
                            </button>
                            <button type="button" class="fs-consent__btn fs-consent__btn--quiet" @click="acceptAll">
                                {{ $t('consent.accept_all') }}
                            </button>
                            <button type="button" class="fs-consent__btn" data-consent="save" @click="saveChoice">
                                {{ $t('consent.save') }}
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </template>
        <p class="visually-hidden" role="status" aria-live="polite">{{ announcement }}</p>
    </div>
</template>

<script lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { defineComponent, markRaw } from 'vue';
import { OPEN_SETTINGS_EVENT, readConsent, saveConsent, type Consent, type ConsentChoice } from '@/lib/consent';
import { TrackingLoader } from '@/lib/tracking';
import type { SiteInfo } from '@/types/models';

type CategoryKey = 'necessary' | 'analytics' | 'marketing';

interface CategoryRow {
    key: CategoryKey;
    checked: boolean;
    locked: boolean;
}

const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex="-1"])';

/**
 * Cookie notice and settings. Renders nothing on the server: the consent
 * cookie is read in mounted(), so SSR and hydration always agree.
 * Trackers (GA4, Meta Pixel) load only after a matching choice.
 */
export default defineComponent({
    name: 'CookieConsent',
    components: { Link },
    data() {
        return {
            ready: false,
            consent: null as Consent | null,
            settingsOpen: false,
            draft: { analytics: false, marketing: false } as ConsentChoice,
            announcement: '',
            returnFocus: null as HTMLElement | null,
            loader: null as TrackingLoader | null,
            removeNavigateListener: null as null | (() => void),
        };
    },
    computed: {
        showBanner(): boolean {
            return this.ready && this.consent === null && !this.settingsOpen;
        },
        categories(): CategoryRow[] {
            return [
                { key: 'necessary', checked: true, locked: true },
                { key: 'analytics', checked: this.draft.analytics, locked: false },
                { key: 'marketing', checked: this.draft.marketing, locked: false },
            ];
        },
    },
    mounted() {
        this.consent = readConsent();
        this.ready = true;

        const tracking = (this.$page.props.site as SiteInfo | undefined)?.tracking;
        this.loader = markRaw(new TrackingLoader({ gaId: tracking?.gaId ?? null, pixelId: tracking?.pixelId ?? null }));
        this.loader.apply(this.consent);

        window.addEventListener(OPEN_SETTINGS_EVENT, this.openSettings);
        this.removeNavigateListener = router.on('navigate', () => {
            // Let the page title update before the page view is recorded.
            window.setTimeout(() => this.loader?.pageView(), 50);
        });
    },
    beforeUnmount() {
        window.removeEventListener(OPEN_SETTINGS_EVENT, this.openSettings);
        this.removeNavigateListener?.();
    },
    methods: {
        acceptAll(): void {
            this.store({ analytics: true, marketing: true });
        },
        rejectAll(): void {
            this.store({ analytics: false, marketing: false });
        },
        saveChoice(): void {
            this.store({ analytics: this.draft.analytics, marketing: this.draft.marketing });
        },
        store(choice: ConsentChoice): void {
            this.consent = saveConsent(choice);
            this.loader?.apply(this.consent);
            this.announcement = this.$t('consent.saved');
            if (this.settingsOpen) {
                this.closeSettings();
            } else if ((this.$el as HTMLElement).querySelector('.fs-consent')?.contains(document.activeElement)) {
                // The banner is about to disappear: continue from the page content, not from nowhere.
                this.focusMain();
            }
        },
        onToggle(key: CategoryKey, event: Event): void {
            if (key === 'necessary') {
                return;
            }
            this.draft[key] = (event.target as HTMLInputElement).checked;
        },
        openSettings(): void {
            if (this.settingsOpen) {
                return;
            }
            const active = document.activeElement;
            this.returnFocus = active instanceof HTMLElement && active !== document.body ? active : null;
            this.draft = {
                analytics: this.consent?.analytics ?? false,
                marketing: this.consent?.marketing ?? false,
            };
            this.settingsOpen = true;
            this.$nextTick(() => {
                const dialog = this.$refs.dialog as HTMLElement | undefined;
                const first = dialog?.querySelector<HTMLElement>('.fs-consent-dialog__close');
                (first ?? dialog)?.focus();
            });
        },
        closeSettings(): void {
            if (!this.settingsOpen) {
                return;
            }
            this.settingsOpen = false;
            const target = this.returnFocus;
            this.returnFocus = null;
            this.$nextTick(() => this.restoreFocus(target));
        },
        /** Back to the control that opened the dialog, or a sensible place when it is gone. */
        restoreFocus(target: HTMLElement | null): void {
            const visible = (element: HTMLElement | null): element is HTMLElement =>
                !!element && element.isConnected && element.getClientRects().length > 0;
            if (visible(target)) {
                target.focus();
                return;
            }
            // The opener is gone (the banner closed after a choice): continue from the page content.
            this.focusMain();
        },
        focusMain(): void {
            document.getElementById('main')?.focus({ preventScroll: true });
        },
        onDialogKeydown(event: KeyboardEvent): void {
            if (event.key === 'Escape') {
                event.preventDefault();
                event.stopPropagation();
                this.closeSettings();
                return;
            }
            if (event.key === 'Tab') {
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
                return;
            }
            if (!dialog.contains(document.activeElement)) {
                event.preventDefault();
                first.focus();
            } else if (event.shiftKey && (document.activeElement === first || document.activeElement === dialog)) {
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
