<template>
    <div class="fs-formwrap">
        <div v-if="submitted" ref="success" class="fs-success" role="status" data-testid="form-success" tabindex="-1">
            <span class="fs-success__icon" aria-hidden="true">
                <svg viewBox="0 0 28 28" fill="none">
                    <path
                        d="M7 14.5l4.5 4.5L21 9.5"
                        stroke="currentColor"
                        stroke-width="2.4"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    />
                </svg>
            </span>
            <h3>{{ mode === 'feedback' ? $t('feedback.success_title') : $t('forms.success_title') }}</h3>
            <p>{{ successMessage }}</p>
            <span v-if="reference" class="fs-success__ref">{{ reference }}</span>
            <button type="button" class="fs-btn fs-btn--ghost fs-btn--sm" @click="reset">
                {{ $t('forms.send_another') }}
            </button>
        </div>

        <form
            v-else
            class="fs-form"
            novalidate
            :aria-describedby="hasErrors ? errorSummaryId : undefined"
            @submit.prevent="submit"
        >
            <div v-if="hasErrors && showSummary" :id="errorSummaryId" class="fs-alert fs-alert--error" role="alert">
                {{ $t('forms.error_summary') }}
            </div>

            <fieldset
                v-if="mode === 'feedback'"
                class="fs-chips"
                :aria-describedby="fieldError('type') ? `${uid}-type-error` : undefined"
            >
                <legend>{{ mode === 'feedback' ? $t('forms.type') : $t('forms.topic_legend') }}</legend>
                <div class="d-flex flex-wrap gap-2 fs-segmented-like" role="radiogroup">
                    <button
                        v-for="chip in chips"
                        :key="chip.value"
                        type="button"
                        class="fs-chip"
                        role="radio"
                        :aria-checked="selectedChip === chip.value ? 'true' : 'false'"
                        @click="pickChip(chip)"
                    >
                        {{ chip.label }}
                    </button>
                </div>
                <div v-if="fieldError('type')" :id="`${uid}-type-error`" class="fs-field__error invalid-feedback">
                    {{ fieldError('type') }}
                </div>
            </fieldset>

            <div class="row g-3">
                <div class="col-md-6">
                    <div class="fs-field" :class="fieldState('name')">
                        <input
                            :id="`${uid}-name`"
                            v-model.trim="form.name"
                            type="text"
                            class="fs-field__control"
                            placeholder=" "
                            autocomplete="name"
                            maxlength="120"
                            :aria-invalid="fieldError('name') ? 'true' : undefined"
                            :aria-describedby="fieldError('name') ? `${uid}-name-error` : undefined"
                            @blur="touch('name')"
                        />
                        <label class="fs-field__label" :for="`${uid}-name`">
                            {{ mode === 'feedback' ? $t('feedback.name_optional') : $t('forms.name') }}
                        </label>
                        <CheckIcon />
                    </div>
                    <div v-if="fieldError('name')" :id="`${uid}-name-error`" class="fs-field__error invalid-feedback">
                        {{ fieldError('name') }}
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="fs-field" :class="fieldState('email')">
                        <input
                            :id="`${uid}-email`"
                            v-model.trim="form.email"
                            type="email"
                            class="fs-field__control"
                            placeholder=" "
                            autocomplete="email"
                            inputmode="email"
                            maxlength="190"
                            :aria-invalid="fieldError('email') ? 'true' : undefined"
                            :aria-describedby="fieldError('email') ? `${uid}-email-error` : undefined"
                            @blur="touch('email')"
                        />
                        <label class="fs-field__label" :for="`${uid}-email`">{{ $t('forms.email') }}</label>
                        <CheckIcon />
                    </div>
                    <div v-if="fieldError('email')" :id="`${uid}-email-error`" class="fs-field__error invalid-feedback">
                        {{ fieldError('email') }}
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="fs-field" :class="fieldState('phone')">
                        <input
                            :id="`${uid}-phone`"
                            v-model.trim="form.phone"
                            type="tel"
                            class="fs-field__control"
                            placeholder=" "
                            autocomplete="tel"
                            inputmode="tel"
                            maxlength="40"
                            :aria-invalid="fieldError('phone') ? 'true' : undefined"
                            @blur="touch('phone')"
                        />
                        <label class="fs-field__label" :for="`${uid}-phone`">{{ $t('forms.phone_optional') }}</label>
                    </div>
                    <div v-if="fieldError('phone')" class="fs-field__error invalid-feedback">
                        {{ fieldError('phone') }}
                    </div>
                </div>
                <div v-if="mode === 'feedback'" class="col-md-6">
                    <div class="fs-field fs-field--filled">
                        <select :id="`${uid}-location`" v-model="form.location_id" class="fs-field__control">
                            <option :value="null">{{ $t('forms.location_any') }}</option>
                            <option v-for="location in locations" :key="location.id" :value="location.id">
                                {{ location.name }}{{ location.demo ? ` (${$t('demo')})` : '' }}
                            </option>
                        </select>
                        <label class="fs-field__label" :for="`${uid}-location`">{{ $t('forms.location') }}</label>
                    </div>
                </div>
                <div :class="mode === 'feedback' ? 'col-12' : 'col-md-6'">
                    <div class="fs-field" :class="fieldState('subject')">
                        <input
                            :id="`${uid}-subject`"
                            v-model="form.subject"
                            type="text"
                            class="fs-field__control"
                            placeholder=" "
                            maxlength="160"
                            :aria-invalid="fieldError('subject') ? 'true' : undefined"
                            @input="subjectAuto = false"
                            @blur="touch('subject')"
                        />
                        <label class="fs-field__label" :for="`${uid}-subject`">{{ $t('forms.subject') }}</label>
                        <CheckIcon />
                    </div>
                    <div v-if="fieldError('subject')" class="fs-field__error invalid-feedback">
                        {{ fieldError('subject') }}
                    </div>
                </div>
                <div class="col-12">
                    <div class="fs-field" :class="fieldState('message')">
                        <textarea
                            :id="`${uid}-message`"
                            ref="message"
                            v-model="form.message"
                            class="fs-field__control"
                            placeholder=" "
                            rows="5"
                            :maxlength="maxMessage"
                            :aria-invalid="fieldError('message') ? 'true' : undefined"
                            :aria-describedby="`${uid}-message-meta`"
                            @input="autosize"
                            @blur="touch('message')"
                        ></textarea>
                        <label class="fs-field__label" :for="`${uid}-message`">{{ $t('forms.message') }}</label>
                    </div>
                    <div :id="`${uid}-message-meta`" class="fs-field__meta">
                        <span v-if="fieldError('message')" class="fs-field__error">{{ fieldError('message') }}</span>
                        <span v-else>{{ $t('forms.message_hint') }}</span>
                        <span class="tabular" aria-live="polite">{{ form.message.length }} / {{ maxMessage }}</span>
                    </div>
                </div>
            </div>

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

            <div>
                <label class="fs-switch" :class="{ 'is-invalid': fieldError('consent') }">
                    <input :id="`${uid}-consent`" v-model="form.consent" type="checkbox" @change="touch('consent')" />
                    <span class="fs-switch__track" aria-hidden="true"></span>
                    <span class="fs-switch__text">
                        {{ $t('forms.consent') }}
                        <Link :href="$url('privacy')">{{ $t('forms.consent_link') }}</Link>
                    </span>
                </label>
                <div v-if="fieldError('consent')" class="fs-field__error invalid-feedback">
                    {{ fieldError('consent') }}
                </div>
            </div>

            <div class="fs-form__footer">
                <p class="fs-form__privacy">
                    {{ mode === 'feedback' ? $t('feedback.privacy') : $t('forms.privacy_short') }}
                </p>
                <button
                    type="submit"
                    class="fs-btn fs-submit"
                    :disabled="processing"
                    :aria-busy="processing ? 'true' : 'false'"
                >
                    <span v-if="processing" class="fs-submit__spinner" aria-hidden="true"></span>
                    {{ processing ? $t('forms.sending') : $t('forms.send') }}
                    <ArrowIcon v-if="!processing" />
                </button>
            </div>
        </form>
    </div>
</template>

<script lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { defineComponent, h, type PropType } from 'vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import type { LocationOption } from '@/types/content';
import type { FlashMessages } from '@/types/models';

type Field = 'type' | 'name' | 'email' | 'phone' | 'subject' | 'message' | 'consent';

interface FormState {
    type: string;
    name: string;
    email: string;
    phone: string;
    location_id: number | null;
    subject: string;
    message: string;
    consent: boolean;
    website: string;
}

interface Chip {
    value: string;
    label: string;
}

const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
const PHONE = /^[0-9+()/\s.-]{6,40}$/;
const CONTACT_TOPICS = ['trial', 'membership', 'personal', 'corporate', 'other'];

/** Small check mark shown inside a valid field. */
const CheckIcon = {
    name: 'CheckIcon',
    render() {
        return h('svg', { class: 'fs-field__check', viewBox: '0 0 18 18', fill: 'none', 'aria-hidden': 'true' }, [
            h('path', {
                d: 'M4 9.5l3 3 7-7',
                stroke: 'currentColor',
                'stroke-width': '2',
                'stroke-linecap': 'round',
                'stroke-linejoin': 'round',
            }),
        ]);
    },
};

function emptyForm(locationId: number | null): FormState {
    return {
        type: '',
        name: '',
        email: '',
        phone: '',
        location_id: locationId,
        subject: '',
        message: '',
        consent: false,
        website: '',
    };
}

/**
 * Contact and feedback form: topic chips, floating labels, validation as you leave a field,
 * a character counter and a confirmation screen. Server-side validation stays the source of truth.
 */
export default defineComponent({
    name: 'ContactForm',
    components: { Link, ArrowIcon, CheckIcon },
    props: {
        action: { type: String, required: true },
        mode: { type: String as PropType<'contact' | 'feedback'>, default: 'contact' },
        locations: { type: Array as PropType<LocationOption[]>, default: () => [] },
        types: { type: Array as PropType<{ value: string; label: string }[]>, default: () => [] },
        defaultLocationId: { type: Number as PropType<number | null>, default: null },
        uid: { type: String, default: 'cf' },
    },
    data() {
        return {
            form: emptyForm(this.defaultLocationId),
            touched: {} as Partial<Record<Field, boolean>>,
            attempted: false,
            processing: false,
            submitted: false,
            successMessage: '',
            subjectAuto: true,
            maxMessage: 5000,
        };
    },
    computed: {
        serverErrors(): Record<string, string> {
            return (this.$page.props.errors ?? {}) as Record<string, string>;
        },
        clientErrors(): Partial<Record<Field, string>> {
            const errors: Partial<Record<Field, string>> = {};
            const f = this.form;
            if (this.mode === 'feedback' && !f.type) errors.type = this.$t('forms.errors.choose');
            if (this.mode !== 'feedback' && f.name.length < 2) errors.name = this.$t('forms.errors.required');
            if (!f.email) errors.email = this.$t('forms.errors.required');
            else if (!EMAIL.test(f.email)) errors.email = this.$t('forms.errors.email');
            if (f.phone && !PHONE.test(f.phone)) errors.phone = this.$t('forms.errors.phone');
            if (this.mode === 'feedback' && f.subject.trim().length < 3)
                errors.subject = this.$t('forms.errors.required');
            if (f.message.trim().length < 10) errors.message = this.$t('forms.errors.min', { min: 10 });
            if (!f.consent) errors.consent = this.$t('forms.errors.consent');
            return errors;
        },
        hasErrors(): boolean {
            return (
                Object.keys(this.serverErrors).length > 0 ||
                (this.attempted && Object.keys(this.clientErrors).length > 0)
            );
        },
        showSummary(): boolean {
            return this.attempted || Object.keys(this.serverErrors).length > 0;
        },
        errorSummaryId(): string {
            return `${this.uid}-errors`;
        },
        chips(): Chip[] {
            if (this.mode === 'feedback') return this.types;
            return CONTACT_TOPICS.map((value) => ({ value, label: this.$t(`contact.topics.${value}`) }));
        },
        selectedChip(): string {
            return this.mode === 'feedback' ? this.form.type : this.topic;
        },
        topic(): string {
            const match = CONTACT_TOPICS.find((value) => this.$t(`contact.topics.${value}`) === this.form.subject);
            return match ?? '';
        },
        flash(): FlashMessages {
            return this.$page.props.flash ?? {};
        },
        reference(): string {
            return this.successMessage.match(/FS-\d{4}-[A-Z0-9]{4}/)?.[0] ?? '';
        },
    },
    methods: {
        touch(field: Field): void {
            this.touched = { ...this.touched, [field]: true };
        },
        fieldError(field: Field): string {
            const server = this.serverErrors[field === 'type' ? 'type' : field];
            if (server) return server;
            return this.touched[field] || this.attempted ? (this.clientErrors[field] ?? '') : '';
        },
        fieldState(field: Field): Record<string, boolean> {
            const error = this.fieldError(field);
            const value = field === 'consent' ? this.form.consent : (this.form[field as keyof FormState] as string);
            return {
                'is-invalid': Boolean(error),
                'is-valid': Boolean(this.touched[field] && !error && value),
            };
        },
        pickChip(chip: Chip): void {
            if (this.mode === 'feedback') {
                this.form.type = chip.value;
                this.touch('type');
                return;
            }
            // The topic fills the subject until the visitor types their own.
            if (this.subjectAuto || !this.form.subject) {
                this.form.subject = chip.label;
                this.subjectAuto = true;
            }
        },
        autosize(): void {
            const area = this.$refs.message as HTMLTextAreaElement | undefined;
            if (!area) return;
            area.style.height = 'auto';
            area.style.height = `${Math.min(area.scrollHeight, 480)}px`;
        },
        focusFirstError(): void {
            this.$nextTick(() => {
                const target = this.$el.querySelector(
                    '[aria-invalid="true"], .fs-switch.is-invalid input, .fs-chips [role="radio"]',
                ) as HTMLElement | null;
                target?.focus();
            });
        },
        submit(): void {
            this.attempted = true;
            if (Object.keys(this.clientErrors).length > 0) {
                this.focusFirstError();
                return;
            }
            const payload: Record<string, string | number | boolean | null> = { ...this.form };
            if (this.mode !== 'feedback') {
                delete payload.type;
            }
            router.post(this.action, payload, {
                preserveScroll: true,
                preserveState: true,
                onStart: () => {
                    this.processing = true;
                },
                onSuccess: () => {
                    if (Object.keys(this.serverErrors).length === 0) {
                        this.successMessage = this.flash.success ?? '';
                        this.submitted = true;
                        this.$nextTick(() => (this.$refs.success as HTMLElement | undefined)?.focus());
                    }
                },
                onError: () => this.focusFirstError(),
                onFinish: () => {
                    this.processing = false;
                },
            });
        },
        reset(): void {
            this.form = emptyForm(this.defaultLocationId);
            this.touched = {};
            this.attempted = false;
            this.subjectAuto = true;
            this.submitted = false;
        },
    },
});
</script>
