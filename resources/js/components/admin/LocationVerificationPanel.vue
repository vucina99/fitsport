<template>
    <section
        id="verifikacija"
        class="adm-card border-start border-4"
        :class="verified ? 'border-success' : 'border-warning'"
        aria-labelledby="loc-verify-title"
    >
        <h2 id="loc-verify-title">Verifikacija vlasnika</h2>
        <template v-if="verified">
            <p class="mb-2"><span class="adm-pill adm-pill--ok">Verifikovano</span></p>
            <p class="small mb-1">
                Potvrđeno: {{ verifiedAt || '-' }}<template v-if="verifiedBy">, {{ verifiedBy }}</template>
            </p>
            <p v-if="note" class="small text-muted">Napomena: {{ note }}</p>
            <ConfirmAction
                label="Poništi verifikaciju"
                title="Poništavanje verifikacije"
                message="Lokacija će biti vraćena u nacrt i isključena iz indeksiranja dok vlasnik ponovo ne potvrdi podatke."
                confirm-label="Poništi"
                method="post"
                :url="$route('admin.locations.unverify', slug)"
                button-class="adm-btn adm-btn--ghost adm-btn--sm"
            />
        </template>
        <form v-else class="adm-form d-grid gap-3" novalidate @submit.prevent="submit">
            <p class="small mb-0">
                Objava i indeksiranje su mogući tek kada vlasnik potvrdi stvarne podatke.
                <template v-if="demo"
                    ><strong>Ovo je demo lokacija:</strong> prvo uklonite oznaku demo i unesite stvarne
                    podatke.</template
                >
            </p>
            <div class="form-check">
                <input
                    id="verify-confirmed"
                    v-model="confirmed"
                    class="form-check-input"
                    type="checkbox"
                    :class="{ 'is-invalid': errors.confirmed }"
                    :disabled="demo"
                />
                <label class="form-check-label" for="verify-confirmed"
                    >Vlasnik je potvrdio adresu, telefon, radno vreme i cene</label
                >
                <div v-if="errors.confirmed" class="invalid-feedback d-block">{{ errors.confirmed }}</div>
            </div>
            <div>
                <label class="form-label" for="verify-note">Napomena (ko je, kada i kako potvrdio)</label>
                <textarea
                    id="verify-note"
                    v-model="noteInput"
                    class="form-control"
                    rows="3"
                    maxlength="1000"
                    :class="{ 'is-invalid': errors.note }"
                    :disabled="demo"
                ></textarea>
                <div v-if="errors.note" class="invalid-feedback">{{ errors.note }}</div>
                <div class="form-text">Interna beleška, ne prikazuje se na sajtu.</div>
            </div>
            <div>
                <button type="submit" class="adm-btn adm-btn--primary" :disabled="processing || demo">
                    {{ processing ? 'Čuvanje...' : 'Potvrdi verifikaciju' }}
                </button>
            </div>
        </form>
    </section>
</template>

<script lang="ts">
import { router } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import ConfirmAction from './ConfirmAction.vue';

/**
 * Explicit owner verification (separate from the content form) and its revocation.
 */
export default defineComponent({
    name: 'LocationVerificationPanel',
    components: { ConfirmAction },
    props: {
        slug: { type: String, required: true },
        verified: { type: Boolean, default: false },
        demo: { type: Boolean, default: false },
        verifiedAt: { type: String as PropType<string | null>, default: null },
        verifiedBy: { type: String as PropType<string | null>, default: null },
        note: { type: String as PropType<string | null>, default: null },
    },
    data() {
        return { confirmed: false, noteInput: '', processing: false };
    },
    computed: {
        errors(): Record<string, string> {
            return (this.$page.props.errors ?? {}) as Record<string, string>;
        },
    },
    methods: {
        submit(): void {
            router.post(
                this.$route('admin.locations.verify', this.slug),
                { confirmed: this.confirmed, note: this.noteInput },
                {
                    preserveScroll: true,
                    onStart: () => (this.processing = true),
                    onFinish: () => (this.processing = false),
                },
            );
        },
    },
});
</script>
