<template>
    <AdminLayout :title="location ? `Lokacija: ${location.name.sr ?? location.slug}` : 'Nova lokacija'">
        <template #actions>
            <a
                v-if="location?.preview_url"
                :href="location.preview_url"
                target="_blank"
                rel="noopener"
                class="adm-btn adm-btn--ghost"
            >
                Pregled stranice<span class="visually-hidden"> (otvara se u novom prozoru)</span>
            </a>
            <Link :href="$route('admin.locations.index')" class="adm-btn adm-btn--ghost">Nazad na listu</Link>
        </template>

        <div v-if="form.is_demo" class="alert alert-warning" role="note">
            <strong>DEMO lokacija.</strong> Adresa, radno vreme, cene i fotografije su privremeni primeri. Stranica je
            uvek noindex, ne pojavljuje se u mapi sajta ni u javnoj navigaciji. Da biste je pretvorili u stvarnu
            lokaciju: unesite stvarne podatke, uklonite oznaku demo, sačuvajte, pa zatražite potvrdu vlasnika.
        </div>
        <div v-if="errorCount" class="alert alert-danger" role="alert">
            Formular sadrži greške ({{ errorCount }}). Ispravite označena polja.
        </div>

        <div class="row g-3">
            <div class="col-xl-8 d-grid gap-3 align-content-start">
                <form id="location-form" class="adm-form d-grid gap-3" novalidate @submit.prevent="submit">
                    <section id="identitet" class="adm-card">
                        <h2>Identitet</h2>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="slug"
                                    >Adresa stranice (slug) <span class="text-danger" aria-hidden="true">*</span></label
                                >
                                <div class="input-group">
                                    <span class="input-group-text">/lokacije/</span>
                                    <input
                                        id="slug"
                                        v-model="form.slug"
                                        type="text"
                                        class="form-control"
                                        :class="{ 'is-invalid': errors.slug }"
                                        maxlength="120"
                                        required
                                        aria-describedby="slug-help"
                                    />
                                    <div v-if="errors.slug" class="invalid-feedback">{{ errors.slug }}</div>
                                </div>
                                <div id="slug-help" class="form-text">
                                    Mala slova bez dijakritika, brojevi i crtice. Promena adrese objavljene lokacije
                                    zahteva preusmerenje.
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="accent">Akcenat</label>
                                <select
                                    id="accent"
                                    v-model="form.accent"
                                    class="form-select"
                                    :class="{ 'is-invalid': errors.accent }"
                                >
                                    <option v-for="accent in accents" :key="accent" :value="accent">
                                        {{ accentLabel(accent) }}
                                    </option>
                                </select>
                            </div>
                            <div class="col-md-3">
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
                        </div>
                    </section>

                    <section id="sadrzaj" class="adm-card">
                        <h2>Tekstovi</h2>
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
                            <TranslatableField
                                id="tagline"
                                v-model="form.tagline"
                                name="tagline"
                                label="Slogan"
                                :errors="errors"
                                :maxlength="200"
                            />
                            <TranslatableField
                                id="intro"
                                v-model="form.intro"
                                name="intro"
                                label="Uvod"
                                type="textarea"
                                :rows="4"
                                :errors="errors"
                                :maxlength="1500"
                            />
                            <TranslatableField
                                id="story"
                                v-model="form.story"
                                name="story"
                                label="Priča o lokaciji"
                                type="rich"
                                :errors="errors"
                            />
                            <LocalizedListEditor
                                id="highlights"
                                v-model="form.highlights"
                                name="highlights"
                                label="Istaknute stavke"
                                kind="pairs"
                                :max="8"
                                :errors="errors"
                                hint="Do 8 stavki sa naslovom i kratkim tekstom."
                            />
                            <LocalizedListEditor
                                id="amenities"
                                v-model="form.amenities"
                                name="amenities"
                                label="Pogodnosti"
                                :max="20"
                                :errors="errors"
                                hint="Npr. parking, svlačionice, tuševi. Navodite samo ono što zaista postoji."
                            />
                        </div>
                    </section>

                    <section id="kontakt" class="adm-card">
                        <h2>Kontakt i adresa</h2>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="address">Adresa</label>
                                <input
                                    id="address"
                                    v-model="form.address_line"
                                    type="text"
                                    class="form-control"
                                    :class="{ 'is-invalid': errors.address_line }"
                                    maxlength="255"
                                    autocomplete="off"
                                />
                                <div v-if="errors.address_line" class="invalid-feedback">{{ errors.address_line }}</div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="city">Grad</label>
                                <input
                                    id="city"
                                    v-model="form.city"
                                    type="text"
                                    class="form-control"
                                    :class="{ 'is-invalid': errors.city }"
                                    maxlength="100"
                                />
                            </div>
                            <div class="col-md-2">
                                <label class="form-label" for="postal">Poštanski broj</label>
                                <input
                                    id="postal"
                                    v-model="form.postal_code"
                                    type="text"
                                    class="form-control"
                                    :class="{ 'is-invalid': errors.postal_code }"
                                    maxlength="20"
                                />
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="phone">Telefon</label>
                                <input
                                    id="phone"
                                    v-model="form.phone"
                                    type="tel"
                                    class="form-control"
                                    :class="{ 'is-invalid': errors.phone }"
                                    maxlength="50"
                                />
                                <div v-if="errors.phone" class="invalid-feedback">{{ errors.phone }}</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="email">E-adresa</label>
                                <input
                                    id="email"
                                    v-model="form.email"
                                    type="email"
                                    class="form-control"
                                    :class="{ 'is-invalid': errors.email }"
                                    maxlength="255"
                                />
                                <div v-if="errors.email" class="invalid-feedback">{{ errors.email }}</div>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="map">Link mape (https)</label>
                                <input
                                    id="map"
                                    v-model="form.map_url"
                                    type="url"
                                    class="form-control"
                                    :class="{ 'is-invalid': errors.map_url }"
                                    maxlength="2048"
                                    aria-describedby="map-help"
                                />
                                <div v-if="errors.map_url" class="invalid-feedback">{{ errors.map_url }}</div>
                                <div id="map-help" class="form-text">
                                    Unesite samo link koji je potvrdio vlasnik. Za demo lokacije ostavite prazno.
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="lat">Geografska širina (opciono)</label>
                                <input
                                    id="lat"
                                    v-model="form.latitude"
                                    type="text"
                                    inputmode="decimal"
                                    class="form-control"
                                    :class="{ 'is-invalid': errors.latitude }"
                                    placeholder="npr. 44.87"
                                />
                                <div v-if="errors.latitude" class="invalid-feedback">{{ errors.latitude }}</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="lng">Geografska dužina (opciono)</label>
                                <input
                                    id="lng"
                                    v-model="form.longitude"
                                    type="text"
                                    inputmode="decimal"
                                    class="form-control"
                                    :class="{ 'is-invalid': errors.longitude }"
                                    placeholder="npr. 20.64"
                                />
                                <div v-if="errors.longitude" class="invalid-feedback">{{ errors.longitude }}</div>
                            </div>
                        </div>
                    </section>

                    <section id="seo" class="adm-card">
                        <h2>SEO</h2>
                        <SeoFieldsEditor
                            id="loc-seo"
                            v-model:title="form.seo_title"
                            v-model:description="form.seo_description"
                            :errors="errors"
                        />
                    </section>
                </form>

                <section v-if="location" id="radno-vreme" class="adm-card">
                    <h2>Radno vreme</h2>
                    <p class="small text-muted">
                        Vreme u Beogradu. Čuva se odvojeno od ostatka formulara, svih 7 dana odjednom.
                    </p>
                    <form class="adm-form" novalidate @submit.prevent="saveHours">
                        <HoursEditor id="hours" v-model="hoursForm" :errors="errors" />
                        <div v-if="errors.hours" class="text-danger small mt-2">{{ errors.hours }}</div>
                        <button type="submit" class="adm-btn adm-btn--primary mt-3" :disabled="savingHours">
                            {{ savingHours ? 'Čuvanje...' : 'Sačuvaj radno vreme' }}
                        </button>
                    </form>
                </section>
                <section v-else class="adm-card">
                    <h2>Radno vreme</h2>
                    <p class="mb-0 small">Radno vreme možete uneti nakon prvog čuvanja lokacije.</p>
                </section>
            </div>

            <div class="col-xl-4 d-grid gap-3 align-content-start">
                <section id="objava" class="adm-card adm-form">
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
                                Objava traži odobren engleski prevod i verifikaciju vlasnika.
                            </div>
                        </div>
                        <div class="form-check">
                            <input
                                id="is-demo"
                                v-model="form.is_demo"
                                class="form-check-input"
                                type="checkbox"
                                :class="{ 'is-invalid': errors.is_demo }"
                                :disabled="location?.is_verified"
                            />
                            <label class="form-check-label" for="is-demo">Demo lokacija (privremeni podaci)</label>
                            <div v-if="errors.is_demo" class="invalid-feedback d-block">{{ errors.is_demo }}</div>
                        </div>
                        <div class="form-check">
                            <input
                                id="is-indexable"
                                v-model="form.is_indexable"
                                class="form-check-input"
                                type="checkbox"
                                :class="{ 'is-invalid': errors.is_indexable }"
                                :disabled="!canIndex"
                                aria-describedby="indexable-help"
                            />
                            <label class="form-check-label" for="is-indexable"
                                >Dozvoli indeksiranje (mapa sajta, pretraživači)</label
                            >
                            <div v-if="errors.is_indexable" class="invalid-feedback d-block">
                                {{ errors.is_indexable }}
                            </div>
                            <div id="indexable-help" class="form-text">
                                Moguće samo za verifikovanu lokaciju koja nije demo.
                            </div>
                        </div>
                    </div>
                </section>

                <div id="prevod">
                    <TranslationReview
                        id="loc-tr"
                        v-model="form.english_confirmed"
                        :status="location?.translation_status ?? 'needs_translation'"
                        :provider-configured="providerConfigured"
                    />
                </div>

                <div>
                    <button type="submit" form="location-form" class="adm-btn adm-btn--primary" :disabled="processing">
                        {{ processing ? 'Čuvanje...' : 'Sačuvaj lokaciju' }}
                    </button>
                </div>

                <LocationVerificationPanel
                    v-if="location"
                    :slug="location.slug"
                    :verified="location.is_verified"
                    :demo="location.is_demo"
                    :verified-at="location.verified_at"
                    :verified-by="location.verified_by"
                    :note="location.verification_note"
                />

                <LocationChecklist v-if="location && checklist.length" :items="checklist" />

                <section v-if="location?.is_demo" class="adm-card">
                    <h2>Brisanje</h2>
                    <p class="small">
                        Brisanje je dozvoljeno samo za demo lokacije. Brišu se i njeno radno vreme, demo cene i demo
                        termini.
                    </p>
                    <ConfirmAction
                        label="Obriši demo lokaciju"
                        title="Brisanje demo lokacije"
                        :message="`Trajno obrisati demo lokaciju ${location.name.sr ?? location.slug}?`"
                        confirm-label="Obriši"
                        :url="$route('admin.locations.destroy', location.slug)"
                        :data="{ confirmed: true }"
                    />
                </section>
            </div>
        </div>
    </AdminLayout>
</template>

<script lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import ConfirmAction from '@/components/admin/ConfirmAction.vue';
import HoursEditor, { type HourRow } from '@/components/admin/HoursEditor.vue';
import LocalizedListEditor, { type LocalizedList } from '@/components/admin/LocalizedListEditor.vue';
import LocationChecklist, { type ChecklistItem } from '@/components/admin/LocationChecklist.vue';
import LocationVerificationPanel from '@/components/admin/LocationVerificationPanel.vue';
import SeoFieldsEditor from '@/components/admin/SeoFieldsEditor.vue';
import TranslatableField, { type Translations } from '@/components/admin/TranslatableField.vue';
import TranslationReview from '@/components/admin/TranslationReview.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';

interface LocationPayload {
    id: number;
    slug: string;
    accent: string;
    sort_order: number;
    name: Translations;
    tagline: Translations;
    intro: Translations;
    story: Translations;
    highlights: LocalizedList;
    amenities: LocalizedList;
    address_line: string | null;
    city: string | null;
    postal_code: string | null;
    phone: string | null;
    email: string | null;
    map_url: string | null;
    latitude: string | null;
    longitude: string | null;
    seo_title: Translations;
    seo_description: Translations;
    status: string;
    is_demo: boolean;
    is_verified: boolean;
    is_indexable: boolean;
    verified_at: string | null;
    verified_by: string | null;
    verification_note: string | null;
    translation_status: string;
    preview_url: string | null;
}

const ACCENT_LABELS: Record<string, string> = { orange: 'Narandžasta', teal: 'Tirkizna', ink: 'Antracit' };

function pair(value: Translations | undefined): Translations {
    return { sr: value?.sr ?? '', en: value?.en ?? '' };
}

function list(value: LocalizedList | undefined): LocalizedList {
    return { sr: [...(value?.sr ?? [])], en: [...(value?.en ?? [])] };
}

export default defineComponent({
    name: 'AdminLocationForm',
    components: {
        AdminLayout,
        ConfirmAction,
        HoursEditor,
        Link,
        LocalizedListEditor,
        LocationChecklist,
        LocationVerificationPanel,
        SeoFieldsEditor,
        TranslatableField,
        TranslationReview,
    },
    props: {
        location: { type: Object as PropType<LocationPayload | null>, default: null },
        hours: { type: Array as PropType<HourRow[]>, required: true },
        checklist: { type: Array as PropType<ChecklistItem[]>, default: () => [] },
        accents: { type: Array as PropType<string[]>, required: true },
    },
    data() {
        const l = this.location;
        return {
            processing: false,
            savingHours: false,
            hoursForm: this.hours.map((row) => ({ ...row, note: { ...row.note } })) as HourRow[],
            form: {
                slug: l?.slug ?? '',
                accent: l?.accent ?? 'orange',
                sort_order: l?.sort_order ?? 0,
                name: pair(l?.name),
                tagline: pair(l?.tagline),
                intro: pair(l?.intro),
                story: pair(l?.story),
                highlights: list(l?.highlights),
                amenities: list(l?.amenities),
                address_line: l?.address_line ?? '',
                city: l?.city ?? '',
                postal_code: l?.postal_code ?? '',
                phone: l?.phone ?? '',
                email: l?.email ?? '',
                map_url: l?.map_url ?? '',
                latitude: l?.latitude ?? '',
                longitude: l?.longitude ?? '',
                seo_title: pair(l?.seo_title),
                seo_description: pair(l?.seo_description),
                is_demo: l?.is_demo ?? false,
                is_indexable: l?.is_indexable ?? false,
                status: l?.status ?? 'draft',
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
        canIndex(): boolean {
            return Boolean(this.location?.is_verified) && !this.form.is_demo;
        },
    },
    watch: {
        'form.is_demo'(value: boolean) {
            if (value) this.form.is_indexable = false;
        },
    },
    methods: {
        accentLabel(accent: string): string {
            return ACCENT_LABELS[accent] ?? accent;
        },
        submit(): void {
            const options = {
                preserveScroll: true,
                preserveState: 'errors' as const,
                onStart: () => (this.processing = true),
                onFinish: () => (this.processing = false),
                onSuccess: () => (this.form.english_confirmed = false),
            };
            if (this.location) {
                router.put(this.$route('admin.locations.update', this.location.slug), this.form, options);
            } else {
                router.post(this.$route('admin.locations.store'), this.form, options);
            }
        },
        saveHours(): void {
            if (!this.location) return;
            router.put(
                this.$route('admin.locations.hours.update', this.location.slug),
                {
                    hours: this.hoursForm.map((row) => ({
                        day_of_week: row.day_of_week,
                        is_closed: row.is_closed,
                        opens_at: row.opens_at,
                        closes_at: row.closes_at,
                        note: row.note,
                    })),
                },
                {
                    preserveScroll: true,
                    preserveState: 'errors',
                    onStart: () => (this.savingHours = true),
                    onFinish: () => (this.savingHours = false),
                },
            );
        },
    },
});
</script>
