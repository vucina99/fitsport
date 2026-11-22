<template>
    <AdminLayout :title="partner ? 'Izmena partnera' : 'Novi partner'">
        <template #actions>
            <Link :href="$route('admin.partners.index')" class="adm-btn adm-btn--ghost">Nazad na listu</Link>
        </template>

        <form class="adm-form row g-3" novalidate @submit.prevent="submit">
            <div class="col-xl-8">
                <section class="adm-card" aria-labelledby="partner-content">
                    <h2 id="partner-content">Podaci o partneru</h2>
                    <div class="d-grid gap-3">
                        <div>
                            <label class="form-label" for="name"
                                >Naziv <span class="text-danger" aria-hidden="true">*</span></label
                            >
                            <input
                                id="name"
                                v-model="form.name"
                                type="text"
                                class="form-control"
                                :class="{ 'is-invalid': errors.name }"
                                maxlength="150"
                                required
                            />
                            <div v-if="errors.name" class="invalid-feedback">{{ errors.name }}</div>
                        </div>
                        <div>
                            <label class="form-label" for="url">Veb adresa</label>
                            <input
                                id="url"
                                v-model="form.url"
                                type="url"
                                inputmode="url"
                                class="form-control"
                                :class="{ 'is-invalid': errors.url }"
                                placeholder="https://"
                                maxlength="2048"
                                aria-describedby="url-help"
                            />
                            <div v-if="errors.url" class="invalid-feedback">{{ errors.url }}</div>
                            <div id="url-help" class="form-text">Samo bezbedne adrese koje počinju sa https://.</div>
                        </div>
                        <TranslatableField
                            id="description"
                            v-model="form.description"
                            name="description"
                            label="Opis"
                            type="textarea"
                            :rows="4"
                            :errors="errors"
                            :maxlength="1000"
                        />
                        <TranslatableField
                            id="benefit"
                            v-model="form.benefit"
                            name="benefit"
                            label="Pogodnost za članove"
                            :errors="errors"
                            :maxlength="300"
                            hint="Na primer: popust uz člansku kartu. Navedite samo potvrđene uslove."
                        />
                    </div>
                </section>

                <section class="adm-card mt-3" aria-labelledby="partner-internal">
                    <h2 id="partner-internal">Interno</h2>
                    <label class="form-label" for="admin_note">Napomena o dozvoli (vidi samo administracija)</label>
                    <textarea
                        id="admin_note"
                        v-model="form.admin_note"
                        class="form-control"
                        :class="{ 'is-invalid': errors.admin_note }"
                        rows="3"
                        maxlength="2000"
                        aria-describedby="admin-note-help"
                    ></textarea>
                    <div v-if="errors.admin_note" class="invalid-feedback">{{ errors.admin_note }}</div>
                    <div id="admin-note-help" class="form-text">
                        Ko je i kada dao dozvolu za naziv i logo, uslovi saradnje i slično.
                    </div>
                </section>
            </div>

            <div class="col-xl-4">
                <section class="adm-card" aria-labelledby="partner-publish">
                    <h2 id="partner-publish">Objava</h2>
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
                        <div v-if="needsPermission" class="alert alert-warning mb-0" role="note">
                            <p class="mb-2">
                                Pre objave proverite da partner pismeno dozvoljava korišćenje svog naziva i logotipa na
                                sajtu.
                            </p>
                            <div class="form-check">
                                <input
                                    id="permission_confirmed"
                                    v-model="form.permission_confirmed"
                                    class="form-check-input"
                                    :class="{ 'is-invalid': errors.permission_confirmed }"
                                    type="checkbox"
                                />
                                <label class="form-check-label" for="permission_confirmed"
                                    >Potvrđujem da imamo dozvolu za naziv i logo</label
                                >
                                <div v-if="errors.permission_confirmed" class="invalid-feedback">
                                    {{ errors.permission_confirmed }}
                                </div>
                            </div>
                        </div>
                        <div class="form-check">
                            <input id="is_demo" v-model="form.is_demo" class="form-check-input" type="checkbox" />
                            <label class="form-check-label" for="is_demo"
                                >DEMO partner (primer, mora biti zamenjen)</label
                            >
                        </div>
                        <div>
                            <label class="form-label" for="sort">Redosled</label>
                            <input
                                id="sort"
                                v-model.number="form.sort_order"
                                type="number"
                                min="0"
                                class="form-control"
                                :class="{ 'is-invalid': errors.sort_order }"
                            />
                            <div v-if="errors.sort_order" class="invalid-feedback">{{ errors.sort_order }}</div>
                        </div>
                        <MediaPicker
                            id="logo"
                            v-model="form.logo_media_id"
                            label="Logo"
                            collection="partner"
                            :preview="partner?.logo ?? null"
                            :error="errors.logo_media_id"
                            hint="Iz kolekcije Partner ili Opšte."
                        />
                    </div>
                </section>
                <TranslationReview
                    id="partner-tr"
                    v-model="form.english_confirmed"
                    :status="partner?.translation_status ?? 'needs_translation'"
                    :provider-configured="providerConfigured"
                />
                <div class="d-flex gap-2 mt-3">
                    <button type="submit" class="adm-btn adm-btn--primary" :disabled="processing">
                        {{ processing ? 'Čuvanje...' : 'Sačuvaj' }}
                    </button>
                </div>
            </div>
        </form>
    </AdminLayout>
</template>

<script lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import MediaPicker, { type MediaPreview } from '@/components/admin/MediaPicker.vue';
import TranslatableField, { type Translations } from '@/components/admin/TranslatableField.vue';
import TranslationReview from '@/components/admin/TranslationReview.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';

interface PartnerPayload {
    id: number;
    name: string;
    url: string | null;
    description: Translations;
    benefit: Translations;
    logo_media_id: number | null;
    logo: MediaPreview | null;
    is_demo: boolean;
    admin_note: string | null;
    sort_order: number;
    status: string;
    translation_status: string;
}

export default defineComponent({
    name: 'AdminPartnerForm',
    components: { AdminLayout, Link, MediaPicker, TranslatableField, TranslationReview },
    props: {
        partner: { type: Object as PropType<PartnerPayload | null>, default: null },
        providerConfigured: { type: Boolean, default: false },
    },
    data() {
        return {
            processing: false,
            form: {
                name: this.partner?.name ?? '',
                url: this.partner?.url ?? '',
                description: {
                    sr: this.partner?.description.sr ?? '',
                    en: this.partner?.description.en ?? '',
                } as Translations,
                benefit: { sr: this.partner?.benefit.sr ?? '', en: this.partner?.benefit.en ?? '' } as Translations,
                logo_media_id: this.partner?.logo_media_id ?? null,
                is_demo: this.partner?.is_demo ?? false,
                admin_note: this.partner?.admin_note ?? '',
                sort_order: this.partner?.sort_order ?? 0,
                status: this.partner?.status ?? 'draft',
                english_confirmed: false,
                permission_confirmed: false,
            },
        };
    },
    computed: {
        errors(): Record<string, string> {
            return (this.$page.props.errors ?? {}) as Record<string, string>;
        },
        needsPermission(): boolean {
            return this.form.status === 'published' && this.partner?.status !== 'published';
        },
    },
    methods: {
        submit(): void {
            const options = {
                preserveScroll: true,
                onStart: () => (this.processing = true),
                onFinish: () => (this.processing = false),
                onSuccess: () => (this.form.english_confirmed = false),
            };
            if (this.partner) {
                router.put(this.$route('admin.partners.update', this.partner.id), this.form, options);
            } else {
                router.post(this.$route('admin.partners.store'), this.form, options);
            }
        },
    },
});
</script>
