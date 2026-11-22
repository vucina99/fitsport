<template>
    <AdminLayout title="Podešavanja sajta">
        <template #actions>
            <Link :href="$route('admin.activity.index')" class="adm-btn adm-btn--ghost">Dnevnik aktivnosti</Link>
        </template>
        <div class="alert alert-info" role="note">
            Oznaka <strong>potvrđeno</strong> znači da je vrednost proverena kod vlasnika. Samo potvrđene vrednosti
            ulaze u strukturirane podatke (Organization za Google). Nepotvrđene vrednosti se mogu prikazati na sajtu,
            ali se ne predstavljaju pretraživačima kao proverene činjenice.
        </div>
        <div v-if="errorCount" class="alert alert-danger" role="alert">
            Formular sadrži greške ({{ errorCount }}). Ispravite označena polja.
        </div>

        <form class="adm-form" novalidate @submit.prevent="submit">
            <div class="adm-card">
                <div class="d-grid gap-4">
                    <div v-for="field in fields" :key="field.field" class="row g-2 align-items-start">
                        <div class="col-lg-7">
                            <label class="form-label" :for="`s-${field.field}`">
                                {{ field.label
                                }}<span v-if="field.field === 'site_name'" class="text-danger" aria-hidden="true">
                                    *</span
                                >
                            </label>
                            <input
                                :id="`s-${field.field}`"
                                v-model="values[field.field]"
                                :type="inputType(field.field)"
                                class="form-control"
                                :class="{ 'is-invalid': errors[`values.${field.field}`] }"
                                :aria-describedby="`s-${field.field}-help`"
                            />
                            <div v-if="errors[`values.${field.field}`]" class="invalid-feedback">
                                {{ errors[`values.${field.field}`] }}
                            </div>
                            <div :id="`s-${field.field}-help`" class="form-text">
                                {{ field.help }}
                                <template v-if="field.note"> Napomena: {{ field.note }}</template>
                                <template v-if="field.updated_at"> Poslednja izmena: {{ field.updated_at }}.</template>
                            </div>
                        </div>
                        <div class="col-lg-5 pt-lg-4">
                            <div class="form-check">
                                <input
                                    :id="`v-${field.field}`"
                                    v-model="verified[field.field]"
                                    class="form-check-input"
                                    type="checkbox"
                                    :class="{ 'is-invalid': errors[`verified.${field.field}`] }"
                                    :disabled="!values[field.field]"
                                />
                                <label class="form-check-label" :for="`v-${field.field}`">Potvrđeno kod vlasnika</label>
                                <div v-if="errors[`verified.${field.field}`]" class="invalid-feedback d-block">
                                    {{ errors[`verified.${field.field}`] }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <button type="submit" class="adm-btn adm-btn--primary mt-3" :disabled="processing">
                {{ processing ? 'Čuvanje...' : 'Sačuvaj podešavanja' }}
            </button>
        </form>
    </AdminLayout>
</template>

<script lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AdminLayout from '@/layouts/AdminLayout.vue';

interface SettingField {
    field: string;
    key: string;
    label: string;
    help: string;
    value: string;
    is_verified: boolean;
    note: string | null;
    updated_at: string | null;
}

export default defineComponent({
    name: 'AdminSettingsEdit',
    components: { AdminLayout, Link },
    props: {
        fields: { type: Array as PropType<SettingField[]>, required: true },
    },
    data() {
        return {
            processing: false,
            values: Object.fromEntries(this.fields.map((f) => [f.field, f.value])) as Record<string, string>,
            verified: Object.fromEntries(this.fields.map((f) => [f.field, f.is_verified])) as Record<string, boolean>,
        };
    },
    computed: {
        errors(): Record<string, string> {
            return (this.$page.props.errors ?? {}) as Record<string, string>;
        },
        errorCount(): number {
            return Object.keys(this.errors).length;
        },
    },
    methods: {
        inputType(field: string): string {
            if (field === 'contact_email') return 'email';
            if (field === 'contact_phone') return 'tel';
            if (field.startsWith('social_')) return 'url';
            return 'text';
        },
        submit(): void {
            const verified = Object.fromEntries(
                Object.entries(this.verified).map(([key, value]) => [key, Boolean(value && this.values[key])]),
            );
            router.put(
                this.$route('admin.settings.update'),
                { values: this.values, verified },
                {
                    preserveScroll: true,
                    preserveState: 'errors',
                    onStart: () => (this.processing = true),
                    onFinish: () => (this.processing = false),
                },
            );
        },
    },
});
</script>
