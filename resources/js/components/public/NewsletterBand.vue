<template>
    <section class="fs-ctaband fs-newsletter" aria-labelledby="newsletter-title" data-testid="newsletter">
        <div class="container-xxl fs-ctaband__inner">
            <div class="fs-ctaband__copy">
                <h2 id="newsletter-title">{{ $t('newsletter.title') }}</h2>
                <p>{{ $t('newsletter.text') }}</p>
            </div>

            <div class="fs-newsletter__side">
                <div
                    v-if="submitted"
                    ref="success"
                    class="fs-newsletter__success"
                    role="status"
                    tabindex="-1"
                    data-testid="newsletter-success"
                >
                    <span class="fs-newsletter__success-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none">
                            <path
                                d="M3.5 6.5h17v11h-17z M3.5 7l8.5 6.5L20.5 7"
                                stroke="currentColor"
                                stroke-width="1.8"
                                stroke-linejoin="round"
                            />
                        </svg>
                    </span>
                    <div>
                        <p class="fs-newsletter__success-title">{{ $t('newsletter.success_title') }}</p>
                        <p class="fs-newsletter__success-text">{{ $t('newsletter.success_text') }}</p>
                        <button type="button" class="fs-newsletter__again" @click="reset">
                            {{ $t('newsletter.another') }}
                        </button>
                    </div>
                </div>

                <form v-else class="fs-newsletter__form" novalidate @submit.prevent="submit">
                    <label class="visually-hidden" :for="`${uid}-email`">{{ $t('newsletter.email') }}</label>
                    <div class="fs-newsletter__row">
                        <input
                            :id="`${uid}-email`"
                            v-model.trim="form.email"
                            type="email"
                            class="fs-newsletter__input"
                            :class="{ 'is-invalid': emailError }"
                            name="email"
                            autocomplete="email"
                            inputmode="email"
                            maxlength="190"
                            :placeholder="$t('newsletter.email')"
                            :aria-invalid="emailError ? 'true' : undefined"
                            :aria-describedby="emailError ? `${uid}-email-error` : undefined"
                            @blur="touched.email = true"
                        />
                        <button
                            type="submit"
                            class="fs-btn fs-ctaband__primary"
                            :disabled="processing"
                            :aria-busy="processing ? 'true' : 'false'"
                        >
                            {{ processing ? $t('newsletter.sending') : $t('newsletter.button') }}
                            <ArrowIcon v-if="!processing" />
                        </button>
                    </div>
                    <p v-if="emailError" :id="`${uid}-email-error`" class="fs-newsletter__error">
                        {{ emailError }}
                    </p>

                    <div class="fs-hp" aria-hidden="true">
                        <label :for="`${uid}-website`">{{ $t('forms.honeypot') }}</label>
                        <input
                            :id="`${uid}-website`"
                            v-model="form.website"
                            type="text"
                            name="website"
                            tabindex="-1"
                            autocomplete="off"
                        />
                    </div>

                    <label class="fs-switch fs-newsletter__consent" :class="{ 'is-invalid': consentError }">
                        <input
                            :id="`${uid}-consent`"
                            v-model="form.consent"
                            type="checkbox"
                            :aria-invalid="consentError ? 'true' : undefined"
                            :aria-describedby="consentError ? `${uid}-consent-error` : undefined"
                            @change="touched.consent = true"
                        />
                        <span class="fs-switch__track" aria-hidden="true"></span>
                        <span class="fs-switch__text">
                            {{ $t('newsletter.consent') }}
                            <Link :href="$url('privacy')">{{ $t('forms.consent_link') }}</Link>
                        </span>
                    </label>
                    <p v-if="consentError" :id="`${uid}-consent-error`" class="fs-newsletter__error">
                        {{ consentError }}
                    </p>
                </form>
            </div>
        </div>
    </section>
</template>

<script lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { defineComponent } from 'vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';

const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

/**
 * Newsletter sign-up before the footer (home and news pages), in the same orange band
 * as the trial call to action. One e-mail field and a consent switch; the server sends
 * a confirmation link (double opt-in).
 */
export default defineComponent({
    name: 'NewsletterBand',
    components: { Link, ArrowIcon },
    props: {
        uid: { type: String, default: 'nl' },
    },
    data() {
        return {
            form: { email: '', consent: false, website: '' },
            touched: { email: false, consent: false },
            attempted: false,
            processing: false,
            submitted: false,
        };
    },
    computed: {
        serverErrors(): Record<string, string> {
            const bag = (this.$page.props.errors as Record<string, unknown> | undefined)?.newsletter;
            return (bag ?? {}) as Record<string, string>;
        },
        emailError(): string {
            if (this.serverErrors.email) return this.serverErrors.email;
            if (!this.touched.email && !this.attempted) return '';
            if (!this.form.email) return this.$t('forms.errors.required');
            return EMAIL.test(this.form.email) ? '' : this.$t('forms.errors.email');
        },
        consentError(): string {
            if (this.serverErrors.consent) return this.serverErrors.consent;
            return this.attempted && !this.form.consent ? this.$t('newsletter.errors.consent') : '';
        },
    },
    methods: {
        submit(): void {
            this.attempted = true;
            if (this.emailError || this.consentError) {
                this.$nextTick(() => (this.$el.querySelector('[aria-invalid="true"]') as HTMLElement | null)?.focus());
                return;
            }
            router.post(this.$url('newsletter'), this.form, {
                preserveScroll: true,
                preserveState: true,
                onStart: () => {
                    this.processing = true;
                },
                onSuccess: (page) => {
                    if ((page.props.flash as { newsletter?: string } | undefined)?.newsletter === 'pending') {
                        this.submitted = true;
                        this.$nextTick(() => (this.$refs.success as HTMLElement | undefined)?.focus());
                    }
                },
                onError: () => {
                    this.$nextTick(() =>
                        (this.$el.querySelector('[aria-invalid="true"]') as HTMLElement | null)?.focus(),
                    );
                },
                onFinish: () => {
                    this.processing = false;
                },
            });
        },
        reset(): void {
            this.form = { email: '', consent: false, website: '' };
            this.touched = { email: false, consent: false };
            this.attempted = false;
            this.submitted = false;
        },
    },
});
</script>
