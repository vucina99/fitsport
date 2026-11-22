<template>
    <AdminLayout title="Mediji i galerija">
        <form class="adm-toolbar adm-form" aria-label="Filteri biblioteke" @submit.prevent="applyFilters">
            <div>
                <label class="form-label" for="f-collection">Kolekcija</label>
                <select id="f-collection" v-model="filterForm.collection" class="form-select">
                    <option value="">Sve</option>
                    <option v-for="option in collections" :key="option.value" :value="option.value">
                        {{ option.label }}
                    </option>
                </select>
            </div>
            <div>
                <label class="form-label" for="f-location">Lokacija</label>
                <select id="f-location" v-model="filterForm.location" class="form-select">
                    <option value="">Sve</option>
                    <option v-for="location in locations" :key="location.id" :value="String(location.id)">
                        {{ location.name }}
                    </option>
                </select>
            </div>
            <div>
                <label class="form-label" for="f-demo">DEMO</label>
                <select id="f-demo" v-model="filterForm.demo" class="form-select">
                    <option value="">Sve</option>
                    <option value="1">Samo DEMO</option>
                    <option value="0">Bez DEMO</option>
                </select>
            </div>
            <button type="submit" class="adm-btn adm-btn--ghost">Primeni</button>
        </form>

        <div class="row g-3">
            <div class="col-xl-8">
                <section class="adm-card" aria-labelledby="library-title">
                    <h2 id="library-title">Biblioteka</h2>
                    <ul v-if="media.data.length" class="adm-media-grid list-unstyled">
                        <li
                            v-for="item in media.data"
                            :key="item.id"
                            class="adm-media-grid__item"
                            :class="{ 'is-selected': item.id === selectedId }"
                        >
                            <img
                                :src="item.thumb"
                                :alt="item.alt.sr || ''"
                                loading="lazy"
                                :width="item.width || undefined"
                                :height="item.height || undefined"
                            />
                            <div class="adm-media-grid__meta">
                                <span class="small">{{ item.alt.sr || 'Bez alternativnog teksta' }}</span>
                                <span class="d-flex flex-wrap gap-1">
                                    <span class="adm-pill">{{ item.collection_label }}</span>
                                    <span v-if="item.is_demo" class="adm-pill adm-pill--demo">DEMO</span>
                                    <span v-if="!item.alt.sr || !item.alt.en" class="adm-pill adm-pill--alert"
                                        >Nedostaje alt</span
                                    >
                                    <span v-if="item.used_in.length" class="adm-pill adm-pill--ok">U upotrebi</span>
                                </span>
                                <button
                                    type="button"
                                    class="adm-btn adm-btn--ghost adm-btn--sm"
                                    :aria-pressed="item.id === selectedId ? 'true' : 'false'"
                                    @click="select(item)"
                                >
                                    Uredi<span class="visually-hidden"> sliku #{{ item.id }}</span>
                                </button>
                            </div>
                        </li>
                    </ul>
                    <p v-else class="adm-empty mb-0">Nema slika za izabrane filtere.</p>
                    <AdminPagination :links="media.links" />
                </section>
            </div>

            <div class="col-xl-4">
                <section v-if="selected" ref="editor" class="adm-card" aria-labelledby="edit-title" tabindex="-1">
                    <h2 id="edit-title">Slika #{{ selected.id }}</h2>
                    <img :src="selected.thumb" alt="" class="img-fluid rounded mb-2" />
                    <p class="small text-muted">
                        {{ selected.width }} x {{ selected.height }} px, {{ selected.size_kb }} KB, {{ selected.mime
                        }}<br />
                        Otpremljeno {{ selected.created_at
                        }}<template v-if="selected.uploaded_by">, {{ selected.uploaded_by }}</template> <br /><a
                            :href="selected.url"
                            target="_blank"
                            rel="noopener"
                            >Otvori original<span class="visually-hidden"> (novi prozor)</span></a
                        >
                    </p>
                    <form class="adm-form d-grid gap-3" novalidate @submit.prevent="save">
                        <TranslatableField
                            id="alt"
                            v-model="edit.alt"
                            name="alt"
                            label="Alternativni tekst"
                            :errors="errors"
                            :maxlength="250"
                            :required="edit.collection === 'gallery'"
                            hint="Opišite šta je na slici (za čitače ekrana i pretragu). Obavezno za galeriju."
                        />
                        <TranslatableField
                            id="caption"
                            v-model="edit.caption"
                            name="caption"
                            label="Opis ispod slike"
                            :errors="errors"
                            :maxlength="300"
                        />
                        <div class="row g-2">
                            <div class="col-sm-6">
                                <label class="form-label" for="e-collection">Kolekcija</label>
                                <select
                                    id="e-collection"
                                    v-model="edit.collection"
                                    class="form-select"
                                    :class="{ 'is-invalid': errors.collection }"
                                >
                                    <option v-for="option in collections" :key="option.value" :value="option.value">
                                        {{ option.label }}
                                    </option>
                                </select>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label" for="e-location">Lokacija</label>
                                <select id="e-location" v-model="edit.location_id" class="form-select">
                                    <option :value="null">Bez lokacije</option>
                                    <option v-for="location in locations" :key="location.id" :value="location.id">
                                        {{ location.name }}
                                    </option>
                                </select>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label" for="e-credit">Autor</label>
                                <input
                                    id="e-credit"
                                    v-model="edit.credit"
                                    type="text"
                                    class="form-control"
                                    maxlength="255"
                                />
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label" for="e-license">Licenca ili dozvola</label>
                                <input
                                    id="e-license"
                                    v-model="edit.license"
                                    type="text"
                                    class="form-control"
                                    maxlength="255"
                                />
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="e-source">Izvor (URL)</label>
                                <input
                                    id="e-source"
                                    v-model="edit.source_url"
                                    type="url"
                                    class="form-control"
                                    :class="{ 'is-invalid': errors.source_url }"
                                    maxlength="2048"
                                />
                                <div v-if="errors.source_url" class="invalid-feedback">{{ errors.source_url }}</div>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label" for="e-sort">Redosled</label>
                                <input
                                    id="e-sort"
                                    v-model.number="edit.sort_order"
                                    type="number"
                                    min="0"
                                    class="form-control"
                                />
                            </div>
                        </div>
                        <div class="form-check">
                            <input id="e-demo" v-model="edit.is_demo" class="form-check-input" type="checkbox" />
                            <label class="form-check-label" for="e-demo">DEMO slika (privremena)</label>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="submit" class="adm-btn adm-btn--primary" :disabled="processing">
                                {{ processing ? 'Čuvanje...' : 'Sačuvaj' }}
                            </button>
                            <button type="button" class="adm-btn adm-btn--ghost" @click="selectedId = null">
                                Zatvori
                            </button>
                        </div>
                    </form>

                    <div class="mt-3">
                        <div v-if="selected.used_in.length" class="alert alert-warning mb-0" role="note">
                            <p class="mb-1">Slika se koristi i ne može se obrisati dok je ne uklonite iz:</p>
                            <ul class="mb-0">
                                <li v-for="use in selected.used_in" :key="use">{{ use }}</li>
                            </ul>
                        </div>
                        <ConfirmAction
                            v-else
                            label="Obriši sliku"
                            title="Brisanje slike"
                            message="Slika i sve njene verzije biće trajno obrisane sa servera."
                            confirm-label="Obriši"
                            :url="$route('admin.media.destroy', selected.id)"
                        />
                    </div>
                </section>

                <section class="adm-card" :class="{ 'mt-3': selected }" aria-labelledby="upload-title">
                    <h2 id="upload-title">Otpremanje</h2>
                    <MediaUploader
                        id="library-upload"
                        :collections="collections"
                        :locations="locations"
                        :max-kb="maxKb"
                        :max-files="maxFiles"
                        collection="gallery"
                    />
                </section>
            </div>
        </div>
    </AdminLayout>
</template>

<script lang="ts">
import { router } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AdminPagination, { type PaginatorLink } from '@/components/admin/AdminPagination.vue';
import ConfirmAction from '@/components/admin/ConfirmAction.vue';
import MediaUploader, { type MediaItem, type Option } from '@/components/admin/MediaUploader.vue';
import TranslatableField, { type Translations } from '@/components/admin/TranslatableField.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';

interface LibraryItem extends MediaItem {
    caption: { sr: string | null; en: string | null };
    credit: string | null;
    license: string | null;
    source_url: string | null;
    sort_order: number;
    mime: string;
    size_kb: number;
    location_name: string | null;
    uploaded_by: string | null;
    created_at: string | null;
    used_in: string[];
}

interface Filters {
    collection: string;
    location: string;
    demo: string;
}

export default defineComponent({
    name: 'AdminMediaIndex',
    components: { AdminLayout, AdminPagination, ConfirmAction, MediaUploader, TranslatableField },
    props: {
        media: { type: Object as PropType<{ data: LibraryItem[]; links: PaginatorLink[] }>, required: true },
        filters: { type: Object as PropType<Filters>, required: true },
        collections: { type: Array as PropType<Option[]>, required: true },
        locations: { type: Array as PropType<{ id: number; name: string }[]>, default: () => [] },
        maxKb: { type: Number, default: 8192 },
        maxFiles: { type: Number, default: 20 },
    },
    data() {
        return {
            filterForm: { ...this.filters } as Filters,
            selectedId: null as number | null,
            processing: false,
            edit: {
                alt: { sr: '', en: '' } as Translations,
                caption: { sr: '', en: '' } as Translations,
                collection: 'general',
                location_id: null as number | null,
                credit: '',
                license: '',
                source_url: '',
                sort_order: 0,
                is_demo: false,
            },
        };
    },
    computed: {
        selected(): LibraryItem | null {
            return this.media.data.find((item) => item.id === this.selectedId) ?? null;
        },
        errors(): Record<string, string> {
            return (this.$page.props.errors ?? {}) as Record<string, string>;
        },
    },
    methods: {
        applyFilters(): void {
            const query = Object.fromEntries(Object.entries(this.filterForm).filter(([, value]) => value !== ''));
            router.get(this.$route('admin.media.index'), query, { preserveState: true, replace: true });
        },
        select(item: LibraryItem): void {
            this.selectedId = item.id;
            this.edit = {
                alt: { sr: item.alt.sr ?? '', en: item.alt.en ?? '' },
                caption: { sr: item.caption.sr ?? '', en: item.caption.en ?? '' },
                collection: item.collection,
                location_id: item.location_id,
                credit: item.credit ?? '',
                license: item.license ?? '',
                source_url: item.source_url ?? '',
                sort_order: item.sort_order,
                is_demo: item.is_demo,
            };
            void this.$nextTick(() => (this.$refs.editor as HTMLElement | undefined)?.focus());
        },
        save(): void {
            if (this.selectedId === null) return;
            router.put(this.$route('admin.media.update', this.selectedId), this.edit, {
                preserveScroll: true,
                preserveState: true,
                onStart: () => (this.processing = true),
                onFinish: () => (this.processing = false),
            });
        },
    },
});
</script>

<style scoped>
.adm-media-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(170px, 1fr));
    gap: 0.9rem;
    margin: 0;
}

.adm-media-grid__item {
    display: grid;
    align-content: start;
    gap: 0.5rem;
    padding: 0.5rem;
    border: 1px solid #d9d9d9;
    border-radius: 6px;
    background: #fff;
}

.adm-media-grid__item.is-selected {
    border-color: #f47720;
    box-shadow: 0 0 0 2px #f47720;
}

.adm-media-grid__item img {
    width: 100%;
    height: auto;
    aspect-ratio: 4 / 3;
    object-fit: cover;
    border-radius: 4px;
    background: #f3f3f3;
}

.adm-media-grid__meta {
    display: grid;
    gap: 0.4rem;
}
</style>
