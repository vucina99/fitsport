<template>
    <div class="adm-card border-start border-4" :class="status === 'approved' ? 'border-success' : 'border-warning'">
        <h2>Engleski prevod</h2>
        <p class="mb-2">
            Trenutno stanje:
            <span class="adm-pill" :class="pillClass">{{ label }}</span>
        </p>
        <p class="small text-muted mb-3">
            Srpski tekst je izvor. Kada promenite srpski tekst, engleska verzija se vraća na proveru.
            <template v-if="providerConfigured"
                >Automatski nacrt prevoda se pravi u pozadini, ali ga urednik mora proveriti pre objave.</template
            >
            <template v-else>Servis za automatski prevod nije podešen, zato engleski tekst unesite ručno.</template>
            Automatski prevod nikada nije garantovano tačan.
        </p>
        <div class="form-check">
            <input
                :id="`${id}-confirm`"
                class="form-check-input"
                type="checkbox"
                :checked="modelValue"
                @change="$emit('update:modelValue', ($event.target as HTMLInputElement).checked)"
            />
            <label class="form-check-label" :for="`${id}-confirm`">
                Proverio/la sam engleski tekst i odobravam ga za objavu
            </label>
        </div>
    </div>
</template>

<script lang="ts">
import { defineComponent } from 'vue';

const LABELS: Record<string, string> = {
    approved: 'Odobreno',
    needs_translation: 'Potreban prevod',
    machine_draft: 'Mašinski nacrt, čeka proveru',
    needs_review: 'Čeka proveru',
};

export default defineComponent({
    name: 'TranslationReview',
    props: {
        id: { type: String, default: 'tr' },
        status: { type: String, default: 'needs_translation' },
        modelValue: { type: Boolean, default: false },
        providerConfigured: { type: Boolean, default: false },
    },
    emits: ['update:modelValue'],
    computed: {
        label(): string {
            return LABELS[this.status] ?? this.status;
        },
        pillClass(): string {
            return this.status === 'approved'
                ? 'adm-pill--ok'
                : this.status === 'needs_translation'
                  ? 'adm-pill--alert'
                  : 'adm-pill--warn';
        },
    },
});
</script>
