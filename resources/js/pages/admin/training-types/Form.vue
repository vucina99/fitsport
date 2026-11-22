<template>
    <AdminLayout :title="type ? 'Izmena programa' : 'Novi program'">
        <template #actions>
            <Link :href="$route('admin.training-types.index')" class="adm-btn adm-btn--ghost">Nazad na listu</Link>
        </template>

        <form class="adm-form row g-3" novalidate @submit.prevent="submit">
            <div class="col-xl-8">
                <section class="adm-card">
                    <h2>Sadržaj</h2>
                    <div class="d-grid gap-3">
                        <TranslatableField
                            id="name"
                            v-model="form.name"
                            name="name"
                            label="Naziv"
                            :errors="errors"
                            :maxlength="120"
                            required
                        />
                        <div>
                            <label class="form-label" for="slug"
                                >Slug (adresa) <span class="text-danger" aria-hidden="true">*</span></label
                            >
                            <input
                                id="slug"
                                v-model="form.slug"
                                type="text"
                                class="form-control"
                                maxlength="80"
                                :class="{ 'is-invalid': errors.slug }"
                                required
                                @focus="slugTouched = true"
                            />
                            <div v-if="errors.slug" class="invalid-feedback">{{ errors.slug }}</div>
                            <div v-else class="form-text">
                                Koristi se u filterima rasporeda. Mala slova, brojevi i crtice.
                            </div>
                        </div>
                        <TranslatableField
                            id="summary"
                            v-model="form.summary"
                            name="summary"
                            label="Kratak opis"
                            type="textarea"
                            :rows="2"
                            :errors="errors"
                            :maxlength="300"
                        />
                        <TranslatableField
                            id="description"
                            v-model="form.description"
                            name="description"
                            label="Opis"
                            type="rich"
                            :errors="errors"
                        />
                    </div>
                </section>
            </div>
            <div class="col-xl-4">
                <section class="adm-card">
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
                        <div class="row g-2">
                            <div class="col-6">
                                <label class="form-label" for="intensity">Intenzitet</label>
                                <select
                                    id="intensity"
                                    v-model.number="form.intensity"
                                    class="form-select"
                                    :class="{ 'is-invalid': errors.intensity }"
                                >
                                    <option :value="1">1 (nizak)</option>
                                    <option :value="2">2 (srednji)</option>
                                    <option :value="3">3 (visok)</option>
                                </select>
                                <div v-if="errors.intensity" class="invalid-feedback">{{ errors.intensity }}</div>
                            </div>
                            <div class="col-6">
                                <label class="form-label" for="duration">Trajanje (min)</label>
                                <input
                                    id="duration"
                                    v-model.number="form.duration_minutes"
                                    type="number"
                                    min="15"
                                    max="240"
                                    step="5"
                                    class="form-control"
                                    :class="{ 'is-invalid': errors.duration_minutes }"
                                />
                                <div v-if="errors.duration_minutes" class="invalid-feedback">
                                    {{ errors.duration_minutes }}
                                </div>
                            </div>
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
                        </div>
                        <div class="form-check">
                            <input id="demo" v-model="form.is_demo" class="form-check-input" type="checkbox" />
                            <label class="form-check-label" for="demo">DEMO program (primer, nije potvrđen)</label>
                        </div>
                        <div>
                            <label class="form-label" for="admin-note">Interna napomena</label>
                            <textarea
                                id="admin-note"
                                v-model="form.admin_note"
                                class="form-control"
                                rows="3"
                                maxlength="2000"
                                :class="{ 'is-invalid': errors.admin_note }"
                            ></textarea>
                            <div class="form-text">Vidljivo samo u administraciji.</div>
                        </div>
                        <p v-if="type && type.sessions_count > 0" class="small text-muted mb-0">
                            Program ima {{ type.sessions_count }} termina u rasporedu, pa se ne može obrisati. Da ga
                            sklonite sa sajta, postavite status Nacrt.
                        </p>
                    </div>
                </section>
                <TranslationReview
                    id="type-tr"
                    v-model="form.english_confirmed"
                    :status="type?.translation_status ?? 'needs_translation'"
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
import TranslatableField, { type Translations } from '@/components/admin/TranslatableField.vue';
import TranslationReview from '@/components/admin/TranslationReview.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { slugify } from '@/components/content/content-utils';

interface TypePayload {
    id: number;
    slug: string;
    name: Translations;
    summary: Translations;
    description: Translations;
    intensity: number;
    duration_minutes: number;
    is_demo: boolean;
    admin_note: string | null;
    sort_order: number;
    status: string;
    translation_status: string;
    sessions_count: number;
}

export default defineComponent({
    name: 'AdminTrainingTypeForm',
    components: { AdminLayout, Link, TranslatableField, TranslationReview },
    props: {
        type: { type: Object as PropType<TypePayload | null>, default: null },
        providerConfigured: { type: Boolean, default: false },
    },
    data() {
        const t = this.type;
        return {
            processing: false,
            slugTouched: Boolean(t),
            form: {
                slug: t?.slug ?? '',
                name: { sr: t?.name.sr ?? '', en: t?.name.en ?? '' } as Translations,
                summary: { sr: t?.summary.sr ?? '', en: t?.summary.en ?? '' } as Translations,
                description: { sr: t?.description.sr ?? '', en: t?.description.en ?? '' } as Translations,
                intensity: t?.intensity ?? 2,
                duration_minutes: t?.duration_minutes ?? 60,
                is_demo: t?.is_demo ?? false,
                admin_note: t?.admin_note ?? '',
                sort_order: t?.sort_order ?? 0,
                status: t?.status ?? 'draft',
                english_confirmed: false,
            },
        };
    },
    computed: {
        errors(): Record<string, string> {
            return (this.$page.props.errors ?? {}) as Record<string, string>;
        },
    },
    watch: {
        'form.name.sr'(value: string | null | undefined) {
            if (!this.slugTouched) this.form.slug = slugify(value ?? '');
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
            if (this.type) {
                router.put(this.$route('admin.training-types.update', this.type.slug), this.form, options);
            } else {
                router.post(this.$route('admin.training-types.store'), this.form, options);
            }
        },
    },
});
</script>
