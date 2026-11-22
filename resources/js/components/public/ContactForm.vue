<template>
    <form
        class="fs-form"
        novalidate
        :aria-describedby="hasErrors ? errorSummaryId : undefined"
        @submit.prevent="submit"
    >
        <div v-if="flash.success" class="fs-alert fs-alert--success" role="status" data-testid="form-success">
            {{ flash.success }}
        </div>
        <div v-if="hasErrors" :id="errorSummaryId" class="fs-alert fs-alert--error" role="alert">
            {{ $t('forms.error_summary') }}
        </div>

        <div v-if="mode === 'feedback'">
            <span :id="`${uid}-type-label`" class="form-label d-block">{{ $t('forms.type') }}</span>
            <div class="fs-segmented" role="radiogroup" :aria-labelledby="`${uid}-type-label`">
                <button
                    v-for="option in types"
                    :key="option.value"
                    type="button"
                    role="radio"
                    :aria-checked="form.type === option.value ? 'true' : 'false'"
                    @click="form.type = option.value"
                >
                    {{ option.label }}
                </button>
            </div>
            <div v-if="errors.type" class="invalid-feedback">{{ errors.type }}</div>
        </div>

        <div class="row g-4">
            <div class="col-md-6">
                <label class="form-label" :for="`${uid}-name`">
                    {{ mode === 'feedback' ? $t('feedback.name_optional') : $t('forms.name') }}
                </label>
                <input
                    :id="`${uid}-name`"
                    v-model="form.name"
                    type="text"
                    class="form-control"
                    :class="{ 'is-invalid': errors.name }"
                    autocomplete="name"
                    :required="mode !== 'feedback'"
                    :aria-invalid="errors.name ? 'true' : undefined"
                    :aria-describedby="errors.name ? `${uid}-name-error` : undefined"
                    maxlength="120"
                />
                <div v-if="errors.name" :id="`${uid}-name-error`" class="invalid-feedback">{{ errors.name }}</div>
            </div>
            <div class="col-md-6">
                <label class="form-label" :for="`${uid}-email`">{{ $t('forms.email') }}</label>
                <input
                    :id="`${uid}-email`"
                    v-model="form.email"
                    type="email"
                    class="form-control"
                    :class="{ 'is-invalid': errors.email }"
                    autocomplete="email"
                    required
                    inputmode="email"
                    :aria-invalid="errors.email ? 'true' : undefined"
                    :aria-describedby="errors.email ? `${uid}-email-error` : undefined"
                    maxlength="190"
                />
                <div v-if="errors.email" :id="`${uid}-email-error`" class="invalid-feedback">{{ errors.email }}</div>
            </div>
            <div class="col-md-6">
                <label class="form-label" :for="`${uid}-phone`">{{ $t('forms.phone_optional') }}</label>
                <input
                    :id="`${uid}-phone`"
                    v-model="form.phone"
                    type="tel"
                    class="form-control"
                    :class="{ 'is-invalid': errors.phone }"
                    autocomplete="tel"
                    inputmode="tel"
                    :aria-invalid="errors.phone ? 'true' : undefined"
                    maxlength="40"
                />
                <div v-if="errors.phone" class="invalid-feedback">{{ errors.phone }}</div>
            </div>
            <div class="col-md-6">
                <label class="form-label" :for="`${uid}-location`">{{ $t('forms.location') }}</label>
                <select
                    :id="`${uid}-location`"
                    v-model="form.location_id"
                    class="form-select"
                    :class="{ 'is-invalid': errors.location_id }"
                >
                    <option :value="null">{{ $t('forms.location_any') }}</option>
                    <option v-for="location in locations" :key="location.id" :value="location.id">
                        {{ location.name }}{{ location.demo ? ` (${$t('demo')})` : '' }}
                    </option>
                </select>
                <div v-if="errors.location_id" class="invalid-feedback">{{ errors.location_id }}</div>
            </div>
            <div class="col-12">
                <label class="form-label" :for="`${uid}-subject`">{{ $t('forms.subject') }}</label>
                <input
                    :id="`${uid}-subject`"
                    v-model="form.subject"
                    type="text"
                    class="form-control"
                    :class="{ 'is-invalid': errors.subject }"
                    :required="mode === 'feedback'"
                    maxlength="160"
                />
                <div v-if="errors.subject" class="invalid-feedback">{{ errors.subject }}</div>
            </div>
            <div class="col-12">
                <label class="form-label" :for="`${uid}-message`">{{ $t('forms.message') }}</label>
                <textarea
                    :id="`${uid}-message`"
                    v-model="form.message"
                    class="form-control"
                    :class="{ 'is-invalid': errors.message }"
                    rows="6"
                    required
                    maxlength="5000"
                    :aria-invalid="errors.message ? 'true' : undefined"
                    :aria-describedby="errors.message ? `${uid}-message-error` : undefined"
                ></textarea>
                <div v-if="errors.message" :id="`${uid}-message-error`" class="invalid-feedback">
                    {{ errors.message }}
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

        <div class="form-check">
            <input
                :id="`${uid}-consent`"
                v-model="form.consent"
                class="form-check-input"
                :class="{ 'is-invalid': errors.consent }"
                type="checkbox"
                required
            />
            <label class="form-check-label" :for="`${uid}-consent`">
                {{ $t('forms.consent') }}
                <Link :href="$url('privacy')">{{ $t('forms.consent_link') }}</Link>
            </label>
            <div v-if="errors.consent" class="invalid-feedback">{{ errors.consent }}</div>
        </div>

        <p class="form-text mb-0">{{ mode === 'feedback' ? $t('feedback.privacy') : $t('forms.privacy_short') }}</p>

        <div>
            <button type="submit" class="fs-btn" :disabled="processing" :aria-busy="processing ? 'true' : 'false'">
                {{ processing ? $t('forms.sending') : $t('forms.send') }}
                <ArrowIcon />
            </button>
        </div>
    </form>
</template>

<script lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import type { LocationOption } from '@/types/content';
import type { FlashMessages } from '@/types/models';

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

function emptyForm(mode: string, types: { value: string }[], locationId: number | null): FormState {
    return {
        type: mode === 'feedback' ? (types[0]?.value ?? 'complaint') : '',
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
 * Contact and feedback form. Plain Options API state posted with the Inertia router,
 * server-side validation errors come back through page props.
 */
export default defineComponent({
    name: 'ContactForm',
    components: { Link, ArrowIcon },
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
            form: emptyForm(this.mode, this.types, this.defaultLocationId),
            processing: false,
        };
    },
    computed: {
        errors(): Record<string, string> {
            return (this.$page.props.errors ?? {}) as Record<string, string>;
        },
        hasErrors(): boolean {
            return Object.keys(this.errors).length > 0;
        },
        flash(): FlashMessages {
            return this.$page.props.flash ?? {};
        },
        errorSummaryId(): string {
            return `${this.uid}-errors`;
        },
    },
    methods: {
        submit(): void {
            const payload: Record<string, unknown> = { ...this.form };
            if (this.mode !== 'feedback') {
                delete payload.type;
            }
            router.post(this.action, payload as Record<string, string | number | boolean | null>, {
                preserveScroll: true,
                preserveState: true,
                onStart: () => {
                    this.processing = true;
                },
                onSuccess: () => {
                    if (!this.hasErrors) {
                        this.form = emptyForm(this.mode, this.types, this.defaultLocationId);
                    }
                },
                onError: () => {
                    this.$nextTick(() => {
                        const firstInvalid = this.$el.querySelector('.is-invalid') as HTMLElement | null;
                        firstInvalid?.focus();
                    });
                },
                onFinish: () => {
                    this.processing = false;
                },
            });
        },
    },
});
</script>
