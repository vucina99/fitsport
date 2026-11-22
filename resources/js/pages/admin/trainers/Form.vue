<template>
    <AdminLayout :title="trainer ? 'Izmena trenera' : 'Novi trener'">
        <template #actions>
            <Link :href="$route('admin.trainers.index')" class="adm-btn adm-btn--ghost">Nazad na listu</Link>
        </template>

        <form class="adm-form row g-3" novalidate @submit.prevent="submit">
            <div class="col-xl-8">
                <section class="adm-card">
                    <h2>Profil</h2>
                    <div class="d-grid gap-3">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="name"
                                    >Ime i prezime <span class="text-danger" aria-hidden="true">*</span></label
                                >
                                <input
                                    id="name"
                                    v-model="form.name"
                                    type="text"
                                    class="form-control"
                                    maxlength="150"
                                    :class="{ 'is-invalid': errors.name }"
                                    required
                                />
                                <div v-if="errors.name" class="invalid-feedback">{{ errors.name }}</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="slug"
                                    >Slug <span class="text-danger" aria-hidden="true">*</span></label
                                >
                                <input
                                    id="slug"
                                    v-model="form.slug"
                                    type="text"
                                    class="form-control"
                                    maxlength="120"
                                    :class="{ 'is-invalid': errors.slug }"
                                    required
                                    @focus="slugTouched = true"
                                />
                                <div v-if="errors.slug" class="invalid-feedback">{{ errors.slug }}</div>
                            </div>
                        </div>
                        <TranslatableField
                            id="role"
                            v-model="form.role"
                            name="role"
                            label="Uloga"
                            :errors="errors"
                            :maxlength="150"
                        />
                        <TranslatableField
                            id="bio"
                            v-model="form.bio"
                            name="bio"
                            label="Biografija"
                            type="rich"
                            :errors="errors"
                        />
                    </div>
                </section>
                <section class="adm-card" aria-labelledby="photo-title">
                    <h2 id="photo-title">Fotografija</h2>
                    <p class="small text-muted">
                        Prikazane su slike iz kolekcije "Trener". Novu sliku dodajte u delu Mediji i galerija.
                    </p>
                    <fieldset>
                        <legend class="visually-hidden">Izaberite fotografiju</legend>
                        <div class="d-flex flex-wrap gap-2">
                            <label class="trainer-photo" :class="{ 'is-selected': form.photo_media_id === null }">
                                <input
                                    v-model="form.photo_media_id"
                                    type="radio"
                                    class="visually-hidden"
                                    name="photo"
                                    :value="null"
                                />
                                <span class="trainer-photo__none">Bez fotografije</span>
                            </label>
                            <label
                                v-for="photo in photos"
                                :key="photo.id"
                                class="trainer-photo"
                                :class="{ 'is-selected': form.photo_media_id === photo.id }"
                            >
                                <input
                                    v-model="form.photo_media_id"
                                    type="radio"
                                    class="visually-hidden"
                                    name="photo"
                                    :value="photo.id"
                                />
                                <img
                                    :src="photo.url"
                                    :alt="photo.alt || `Slika #${photo.id}`"
                                    width="96"
                                    height="96"
                                    loading="lazy"
                                />
                                <span v-if="photo.is_demo" class="adm-pill adm-pill--demo">DEMO</span>
                            </label>
                        </div>
                    </fieldset>
                    <div v-if="errors.photo_media_id" class="text-danger small mt-2" role="alert">
                        {{ errors.photo_media_id }}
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
                                aria-describedby="status-help"
                            >
                                <option value="draft">Nacrt</option>
                                <option value="published">Objavljeno</option>
                            </select>
                            <div id="status-help" class="form-text">
                                Objava je moguća tek kada je engleski prevod odobren.
                            </div>
                        </div>
                        <div
                            v-if="form.status === 'published' && !form.is_demo"
                            class="alert alert-warning small mb-0"
                            role="note"
                        >
                            {{ consentReminder }}
                        </div>
                        <div class="form-check">
                            <input id="demo" v-model="form.is_demo" class="form-check-input" type="checkbox" />
                            <label class="form-check-label" for="demo">DEMO profil (primer, nije stvarna osoba)</label>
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
                        <div>
                            <label class="form-label" for="admin-note">Saglasnost i interna napomena</label>
                            <textarea
                                id="admin-note"
                                v-model="form.admin_note"
                                class="form-control"
                                rows="3"
                                maxlength="2000"
                                :class="{ 'is-invalid': errors.admin_note }"
                            ></textarea>
                            <div class="form-text">
                                Zabeležite kada i kako je trener dao saglasnost za objavu. Vidljivo samo u
                                administraciji.
                            </div>
                        </div>
                    </div>
                </section>
                <TranslationReview
                    id="trainer-tr"
                    v-model="form.english_confirmed"
                    :status="trainer?.translation_status ?? 'needs_translation'"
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
import { slugify } from '@/components/content/content-utils';
import AdminLayout from '@/layouts/AdminLayout.vue';

interface TrainerPayload {
    id: number;
    name: string;
    slug: string;
    role: Translations;
    bio: Translations;
    photo_media_id: number | null;
    is_demo: boolean;
    admin_note: string | null;
    sort_order: number;
    status: string;
    translation_status: string;
}

interface PhotoOption {
    id: number;
    url: string;
    alt: string | null;
    is_demo: boolean;
}

export default defineComponent({
    name: 'AdminTrainerForm',
    components: { AdminLayout, Link, TranslatableField, TranslationReview },
    props: {
        trainer: { type: Object as PropType<TrainerPayload | null>, default: null },
        photos: { type: Array as PropType<PhotoOption[]>, default: () => [] },
        consentReminder: { type: String, default: '' },
        providerConfigured: { type: Boolean, default: false },
    },
    data() {
        const t = this.trainer;
        return {
            processing: false,
            slugTouched: Boolean(t),
            form: {
                name: t?.name ?? '',
                slug: t?.slug ?? '',
                role: { sr: t?.role.sr ?? '', en: t?.role.en ?? '' } as Translations,
                bio: { sr: t?.bio.sr ?? '', en: t?.bio.en ?? '' } as Translations,
                photo_media_id: t?.photo_media_id ?? null,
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
        'form.name'(value: string) {
            if (!this.slugTouched) this.form.slug = slugify(value);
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
            if (this.trainer) {
                router.put(this.$route('admin.trainers.update', this.trainer.id), this.form, options);
            } else {
                router.post(this.$route('admin.trainers.store'), this.form, options);
            }
        },
    },
});
</script>

<style scoped>
.trainer-photo {
    position: relative;
    display: grid;
    place-items: center;
    width: 104px;
    height: 104px;
    padding: 4px;
    border: 2px solid var(--line);
    border-radius: var(--radius-sm);
    cursor: pointer;
}

.trainer-photo img {
    width: 96px;
    height: 96px;
    object-fit: cover;
    border-radius: 4px;
}

.trainer-photo .adm-pill {
    position: absolute;
    left: 6px;
    bottom: 6px;
}

.trainer-photo.is-selected {
    border-color: var(--color-primary);
    box-shadow: 0 0 0 2px var(--color-primary);
}

.trainer-photo:focus-within {
    outline: 3px solid var(--ink);
    outline-offset: 2px;
}

.trainer-photo__none {
    font-size: 0.8rem;
    text-align: center;
    color: var(--ink-soft);
}
</style>
