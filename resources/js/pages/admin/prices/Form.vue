<template>
    <AdminLayout :title="plan ? 'Izmena cene' : 'Nova cena'">
        <template #actions>
            <Link :href="$route('admin.prices.index')" class="adm-btn adm-btn--ghost">Nazad na cenovnik</Link>
        </template>

        <form class="adm-form row g-3" novalidate @submit.prevent="submit">
            <div class="col-xl-8">
                <section class="adm-card">
                    <h2>Osnovno</h2>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="location"
                                >Lokacija <span class="text-danger" aria-hidden="true">*</span></label
                            >
                            <select
                                id="location"
                                v-model="form.location_id"
                                class="form-select"
                                :class="{ 'is-invalid': errors.location_id }"
                                required
                                aria-describedby="location-help"
                            >
                                <option :value="null" disabled>Izaberite lokaciju</option>
                                <option v-for="item in locations" :key="item.id" :value="item.id">
                                    {{ item.name
                                    }}{{ item.is_demo && !item.is_verified ? ' (DEMO, nije verifikovana)' : '' }}
                                </option>
                            </select>
                            <div v-if="errors.location_id" class="invalid-feedback">{{ errors.location_id }}</div>
                            <div v-else-if="demoLocationWarning" id="location-help" class="form-text text-danger">
                                Ova lokacija je DEMO i nije verifikovana. Cena mora biti označena kao DEMO.
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="category"
                                >Kategorija <span class="text-danger" aria-hidden="true">*</span></label
                            >
                            <select
                                id="category"
                                v-model="form.price_category_id"
                                class="form-select"
                                :class="{ 'is-invalid': errors.price_category_id }"
                                required
                            >
                                <option :value="null" disabled>Izaberite kategoriju</option>
                                <option v-for="item in categories" :key="item.id" :value="item.id">
                                    {{ item.name }}
                                </option>
                            </select>
                            <div v-if="errors.price_category_id" class="invalid-feedback">
                                {{ errors.price_category_id }}
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="price"
                                >Cena (RSD) <span class="text-danger" aria-hidden="true">*</span></label
                            >
                            <input
                                id="price"
                                v-model.number="form.price"
                                type="number"
                                inputmode="numeric"
                                min="0"
                                max="1000000"
                                step="1"
                                class="form-control"
                                :class="{ 'is-invalid': errors.price }"
                                required
                            />
                            <div v-if="errors.price" class="invalid-feedback">{{ errors.price }}</div>
                            <div v-else class="form-text">Ceo iznos u dinarima, bez decimala.</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="unit"
                                >Jedinica <span class="text-danger" aria-hidden="true">*</span></label
                            >
                            <select
                                id="unit"
                                v-model="form.unit"
                                class="form-select"
                                :class="{ 'is-invalid': errors.unit }"
                                required
                            >
                                <option v-for="item in units" :key="item.value" :value="item.value">
                                    {{ item.label }}
                                </option>
                            </select>
                            <div v-if="errors.unit" class="invalid-feedback">{{ errors.unit }}</div>
                        </div>
                        <div class="col-md-4">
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
                        <div class="col-md-6">
                            <label class="form-label" for="valid-from">Važi od</label>
                            <input
                                id="valid-from"
                                v-model="form.valid_from"
                                type="date"
                                class="form-control"
                                :class="{ 'is-invalid': errors.valid_from }"
                            />
                            <div v-if="errors.valid_from" class="invalid-feedback">{{ errors.valid_from }}</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="valid-until">Važi do</label>
                            <input
                                id="valid-until"
                                v-model="form.valid_until"
                                type="date"
                                class="form-control"
                                :min="form.valid_from || undefined"
                                :class="{ 'is-invalid': errors.valid_until }"
                            />
                            <div v-if="errors.valid_until" class="invalid-feedback">{{ errors.valid_until }}</div>
                            <div v-else class="form-text">
                                Prazno znači bez krajnjeg datuma. Istekle cene se ne prikazuju na sajtu.
                            </div>
                        </div>
                    </div>
                </section>
                <section class="adm-card">
                    <h2>Tekst</h2>
                    <div class="d-grid gap-3">
                        <TranslatableField
                            id="name"
                            v-model="form.name"
                            name="name"
                            label="Naziv"
                            :errors="errors"
                            :maxlength="150"
                            required
                        />
                        <TranslatableField
                            id="description"
                            v-model="form.description"
                            name="description"
                            label="Opis"
                            type="textarea"
                            :rows="3"
                            :errors="errors"
                            :maxlength="1000"
                        />
                        <TranslatableField
                            id="conditions"
                            v-model="form.conditions"
                            name="conditions"
                            label="Uslovi"
                            type="textarea"
                            :rows="3"
                            :errors="errors"
                            :maxlength="1000"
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
                        <div class="form-check">
                            <input id="featured" v-model="form.is_featured" class="form-check-input" type="checkbox" />
                            <label class="form-check-label" for="featured">Istaknuta cena</label>
                        </div>
                        <div class="form-check">
                            <input
                                id="demo"
                                v-model="form.is_demo"
                                class="form-check-input"
                                type="checkbox"
                                aria-describedby="demo-help"
                            />
                            <label class="form-check-label" for="demo">DEMO podatak (primer, nije stvarna cena)</label>
                            <div id="demo-help" class="form-text">
                                DEMO cene se na sajtu prikazuju sa oznakom DEMO i nikada kao proverene.
                            </div>
                        </div>
                        <div class="form-check">
                            <input
                                id="confirm"
                                v-model="form.needs_confirmation"
                                class="form-check-input"
                                type="checkbox"
                            />
                            <label class="form-check-label" for="confirm">Čeka potvrdu vlasnika</label>
                        </div>
                        <div v-if="form.needs_confirmation">
                            <label class="form-label" for="confirmation-note">Interna napomena</label>
                            <textarea
                                id="confirmation-note"
                                v-model="form.confirmation_note"
                                class="form-control"
                                rows="3"
                                maxlength="1000"
                                :class="{ 'is-invalid': errors.confirmation_note }"
                            ></textarea>
                            <div v-if="errors.confirmation_note" class="invalid-feedback">
                                {{ errors.confirmation_note }}
                            </div>
                            <div v-else class="form-text">Vidljivo samo u administraciji.</div>
                        </div>
                    </div>
                </section>
                <TranslationReview
                    id="price-tr"
                    v-model="form.english_confirmed"
                    :status="plan?.translation_status ?? 'needs_translation'"
                    :provider-configured="providerConfigured"
                />
                <div class="d-flex gap-2 mt-3">
                    <button type="submit" class="adm-btn adm-btn--primary" :disabled="processing">
                        {{ processing ? 'Čuvanje...' : 'Sačuvaj' }}
                    </button>
                </div>

                <section v-if="plan" class="adm-card mt-3" aria-labelledby="dup-title">
                    <h2 id="dup-title">Kopiraj na drugu lokaciju</h2>
                    <p class="small text-muted">
                        Kopija se pravi kao nacrt sa istim tekstom i statusom prevoda. Proverite cenu za novu lokaciju
                        pre objave.
                    </p>
                    <label class="form-label" for="dup-location">Ciljna lokacija</label>
                    <select
                        id="dup-location"
                        v-model="duplicateTo"
                        class="form-select"
                        :class="{ 'is-invalid': errors.location_id && duplicateTo }"
                    >
                        <option :value="null" disabled>Izaberite lokaciju</option>
                        <option v-for="item in otherLocations" :key="item.id" :value="item.id">
                            {{ item.name }}{{ item.is_demo ? ' (DEMO)' : '' }}
                        </option>
                    </select>
                    <button
                        type="button"
                        class="adm-btn adm-btn--ghost mt-2"
                        :disabled="!duplicateTo || processing"
                        @click="duplicate"
                    >
                        Napravi kopiju
                    </button>
                </section>
            </div>
        </form>
    </AdminLayout>
</template>

<script lang="ts">
import type { RequestPayload } from '@inertiajs/core';
import { Link, router } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import TranslatableField, { type Translations } from '@/components/admin/TranslatableField.vue';
import TranslationReview from '@/components/admin/TranslationReview.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';

interface PlanPayload {
    id: number;
    location_id: number;
    price_category_id: number;
    name: Translations;
    description: Translations;
    conditions: Translations;
    price: number;
    unit: string;
    valid_from: string | null;
    valid_until: string | null;
    is_featured: boolean;
    is_demo: boolean;
    needs_confirmation: boolean;
    confirmation_note: string | null;
    sort_order: number;
    status: string;
    translation_status: string;
}

interface LocationOption {
    id: number;
    name: string;
    is_demo: boolean;
    is_verified: boolean;
}

export default defineComponent({
    name: 'AdminPriceForm',
    components: { AdminLayout, Link, TranslatableField, TranslationReview },
    props: {
        plan: { type: Object as PropType<PlanPayload | null>, default: null },
        defaults: {
            type: Object as PropType<{ location_id: number | null; price_category_id: number | null } | null>,
            default: null,
        },
        locations: { type: Array as PropType<LocationOption[]>, required: true },
        categories: { type: Array as PropType<{ id: number; name: string }[]>, required: true },
        units: { type: Array as PropType<{ value: string; label: string }[]>, required: true },
        providerConfigured: { type: Boolean, default: false },
    },
    data() {
        const p = this.plan;
        return {
            processing: false,
            duplicateTo: null as number | null,
            form: {
                location_id: p?.location_id ?? this.defaults?.location_id ?? null,
                price_category_id: p?.price_category_id ?? this.defaults?.price_category_id ?? null,
                name: { sr: p?.name.sr ?? '', en: p?.name.en ?? '' } as Translations,
                description: { sr: p?.description.sr ?? '', en: p?.description.en ?? '' } as Translations,
                conditions: { sr: p?.conditions.sr ?? '', en: p?.conditions.en ?? '' } as Translations,
                price: p?.price ?? 0,
                unit: p?.unit ?? 'month',
                valid_from: p?.valid_from ?? '',
                valid_until: p?.valid_until ?? '',
                is_featured: p?.is_featured ?? false,
                is_demo: p?.is_demo ?? false,
                needs_confirmation: p?.needs_confirmation ?? false,
                confirmation_note: p?.confirmation_note ?? '',
                sort_order: p?.sort_order ?? 0,
                status: p?.status ?? 'draft',
                english_confirmed: false,
            },
        };
    },
    computed: {
        errors(): Record<string, string> {
            return (this.$page.props.errors ?? {}) as Record<string, string>;
        },
        selectedLocation(): LocationOption | undefined {
            return this.locations.find((l) => l.id === this.form.location_id);
        },
        demoLocationWarning(): boolean {
            const l = this.selectedLocation;
            return Boolean(l && l.is_demo && !l.is_verified && !this.form.is_demo);
        },
        otherLocations(): LocationOption[] {
            return this.locations.filter((l) => l.id !== this.plan?.location_id);
        },
    },
    methods: {
        payload(): RequestPayload {
            return {
                ...this.form,
                valid_from: this.form.valid_from || null,
                valid_until: this.form.valid_until || null,
                confirmation_note: this.form.needs_confirmation ? this.form.confirmation_note || null : null,
            };
        },
        submit(): void {
            const options = {
                preserveScroll: true,
                onStart: () => (this.processing = true),
                onFinish: () => (this.processing = false),
                onSuccess: () => (this.form.english_confirmed = false),
            };
            if (this.plan) {
                router.put(this.$route('admin.prices.update', this.plan.id), this.payload(), options);
            } else {
                router.post(this.$route('admin.prices.store'), this.payload(), options);
            }
        },
        duplicate(): void {
            if (!this.plan || !this.duplicateTo) return;
            router.post(
                this.$route('admin.prices.duplicate', this.plan.id),
                { location_id: this.duplicateTo },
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
