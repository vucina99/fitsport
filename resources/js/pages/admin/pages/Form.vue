<template>
    <AdminLayout :title="`Stranica: ${page.label}`">
        <template #actions>
            <a
                v-if="page.public_url"
                :href="page.public_url"
                target="_blank"
                rel="noopener"
                class="adm-btn adm-btn--ghost"
            >
                Pregled stranice<span class="visually-hidden"> (otvara se u novom prozoru)</span>
            </a>
            <Link :href="$route('admin.pages.index')" class="adm-btn adm-btn--ghost">Nazad na listu</Link>
        </template>

        <div v-if="page.requires_legal_approval && !page.legal_approved_at" class="alert alert-warning" role="note">
            <strong>Pravni tekst je nacrt.</strong> Dok ga odgovorna osoba ne odobri, stranica se prikazuje sa oznakom
            nacrta i nije indeksirana (noindex), bez obzira na status i podešavanje indeksiranja.
        </div>
        <div v-if="errorCount" class="alert alert-danger" role="alert">
            Formular sadrži greške ({{ errorCount }}). Ispravite označena polja.
        </div>

        <div class="row g-3">
            <div class="col-xl-8">
                <form id="page-form" class="adm-form d-grid gap-3" novalidate @submit.prevent="submit">
                    <section class="adm-card">
                        <h2>Sadržaj</h2>
                        <div class="d-grid gap-3">
                            <TranslatableField
                                id="title"
                                v-model="form.title"
                                name="title"
                                label="Naslov"
                                :errors="errors"
                                :maxlength="160"
                                required
                                :hint="titleHint"
                            />
                            <TranslatableField
                                id="lead"
                                v-model="form.lead"
                                name="lead"
                                label="Uvod"
                                type="textarea"
                                :rows="3"
                                :errors="errors"
                                :maxlength="600"
                            />
                            <TranslatableField
                                id="body"
                                v-model="form.body"
                                name="body"
                                label="Tekst"
                                type="rich"
                                :errors="errors"
                            />
                        </div>
                    </section>
                    <section class="adm-card">
                        <h2>SEO</h2>
                        <SeoFieldsEditor
                            id="page-seo"
                            v-model:title="form.seo_title"
                            v-model:description="form.seo_description"
                            :errors="errors"
                        />
                    </section>
                </form>
            </div>
            <div class="col-xl-4 d-grid gap-3 align-content-start">
                <section class="adm-card adm-form">
                    <h2>Objava</h2>
                    <div class="d-grid gap-3">
                        <div>
                            <label class="form-label" for="status">Status</label>
                            <select
                                id="status"
                                v-model="form.status"
                                class="form-select"
                                :class="{ 'is-invalid': errors.status }"
                            >
                                <option value="draft">Nacrt</option>
                                <option value="published">Objavljeno</option>
                            </select>
                            <div class="form-text">Objava je moguća tek kada je engleski prevod odobren.</div>
                        </div>
                        <div class="form-check">
                            <input
                                id="is-indexable"
                                v-model="form.is_indexable"
                                class="form-check-input"
                                type="checkbox"
                            />
                            <label class="form-check-label" for="is-indexable">Dozvoli indeksiranje</label>
                        </div>
                    </div>
                </section>
                <TranslationReview
                    id="page-tr"
                    v-model="form.english_confirmed"
                    :status="page.translation_status"
                    :provider-configured="providerConfigured"
                />
                <div>
                    <button type="submit" form="page-form" class="adm-btn adm-btn--primary" :disabled="processing">
                        {{ processing ? 'Čuvanje...' : 'Sačuvaj stranicu' }}
                    </button>
                </div>

                <section
                    v-if="page.requires_legal_approval"
                    class="adm-card border-start border-4"
                    :class="page.legal_approved_at ? 'border-success' : 'border-warning'"
                >
                    <h2>Pravno odobrenje</h2>
                    <p v-if="page.legal_approved_at" class="small mb-0">
                        Odobreno: {{ page.legal_approved_at }}. Svaka izmena naslova, uvoda ili teksta poništava
                        odobrenje.
                    </p>
                    <form v-else class="d-grid gap-2" novalidate @submit.prevent="approveLegal">
                        <p class="small mb-0">Odobrava se tekst koji je trenutno sačuvan. Prvo sačuvajte izmene.</p>
                        <div class="form-check">
                            <input
                                id="legal-confirmed"
                                v-model="legalConfirmed"
                                class="form-check-input"
                                type="checkbox"
                                :class="{ 'is-invalid': errors.confirmed }"
                            />
                            <label class="form-check-label" for="legal-confirmed"
                                >Pravni tekst je pregledala i odobrila odgovorna osoba</label
                            >
                            <div v-if="errors.confirmed" class="invalid-feedback d-block">{{ errors.confirmed }}</div>
                        </div>
                        <div>
                            <button type="submit" class="adm-btn adm-btn--primary adm-btn--sm" :disabled="approving">
                                Odobri pravni tekst
                            </button>
                        </div>
                    </form>
                </section>
            </div>
        </div>
    </AdminLayout>
</template>

<script lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import SeoFieldsEditor from '@/components/admin/SeoFieldsEditor.vue';
import TranslatableField, { type Translations } from '@/components/admin/TranslatableField.vue';
import TranslationReview from '@/components/admin/TranslationReview.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';

interface PagePayload {
    id: number;
    key: string;
    label: string;
    title: Translations;
    lead: Translations;
    body: Translations;
    seo_title: Translations;
    seo_description: Translations;
    status: string;
    is_indexable: boolean;
    requires_legal_approval: boolean;
    legal_approved_at: string | null;
    translation_status: string;
    public_url: string | null;
}

function pair(value: Translations | undefined): Translations {
    return { sr: value?.sr ?? '', en: value?.en ?? '' };
}

export default defineComponent({
    name: 'AdminPageForm',
    components: { AdminLayout, Link, SeoFieldsEditor, TranslatableField, TranslationReview },
    props: {
        page: { type: Object as PropType<PagePayload>, required: true },
    },
    data() {
        return {
            processing: false,
            approving: false,
            legalConfirmed: false,
            form: {
                title: pair(this.page.title),
                lead: pair(this.page.lead),
                body: pair(this.page.body),
                seo_title: pair(this.page.seo_title),
                seo_description: pair(this.page.seo_description),
                status: this.page.status,
                is_indexable: this.page.is_indexable,
                english_confirmed: false,
            },
        };
    },
    computed: {
        errors(): Record<string, string> {
            return (this.$page.props.errors ?? {}) as Record<string, string>;
        },
        errorCount(): number {
            return Object.keys(this.errors).length;
        },
        providerConfigured(): boolean {
            return Boolean(this.$page.props.translationProviderConfigured);
        },
        titleHint(): string {
            return this.page.key === 'home'
                ? 'Znak | u naslovu početne stranice označava dizajnirani prelom reda (npr. "Snaga|u pokretu").'
                : '';
        },
    },
    methods: {
        submit(): void {
            router.put(this.$route('admin.pages.update', this.page.key), this.form, {
                preserveScroll: true,
                preserveState: 'errors',
                onStart: () => (this.processing = true),
                onFinish: () => (this.processing = false),
                onSuccess: () => (this.form.english_confirmed = false),
            });
        },
        approveLegal(): void {
            router.post(
                this.$route('admin.pages.legal-approve', this.page.key),
                { confirmed: this.legalConfirmed },
                {
                    preserveScroll: true,
                    preserveState: 'errors',
                    onStart: () => (this.approving = true),
                    onFinish: () => (this.approving = false),
                },
            );
        },
    },
});
</script>
