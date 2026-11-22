<template>
    <div class="adm-media-picker">
        <p :id="`${id}-label`" class="form-label mb-1">{{ label }}</p>
        <div class="d-flex align-items-start gap-3">
            <div class="adm-media-picker__preview" :class="{ 'border-danger': error }">
                <img v-if="current" :src="current.thumb" :alt="current.alt.sr || ''" />
                <span v-else class="small text-muted">Nije izabrana</span>
            </div>
            <div class="d-grid gap-2">
                <button
                    type="button"
                    class="adm-btn adm-btn--ghost adm-btn--sm"
                    :aria-describedby="`${id}-label`"
                    @click="open"
                >
                    {{ current ? 'Promeni sliku' : 'Izaberi sliku' }}
                </button>
                <button v-if="current" type="button" class="adm-btn adm-btn--ghost adm-btn--sm" @click="clear">
                    Ukloni
                </button>
            </div>
        </div>
        <div v-if="error" class="invalid-feedback d-block">{{ error }}</div>
        <div v-if="hint" class="form-text">{{ hint }}</div>

        <Teleport to="body">
            <div ref="modal" class="modal fade" tabindex="-1" :aria-labelledby="`${id}-title`" aria-hidden="true">
                <div class="modal-dialog modal-xl modal-dialog-scrollable">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h2 :id="`${id}-title`" class="modal-title h5">{{ label }}: biblioteka medija</h2>
                            <button
                                type="button"
                                class="btn-close"
                                data-bs-dismiss="modal"
                                aria-label="Zatvori"
                            ></button>
                        </div>
                        <div class="modal-body">
                            <form class="adm-toolbar adm-form mb-3" role="search" @submit.prevent="load(1)">
                                <div>
                                    <label class="form-label" :for="`${id}-q`">Pretraga po alternativnom tekstu</label>
                                    <input :id="`${id}-q`" v-model="q" type="search" class="form-control" />
                                </div>
                                <div class="form-check align-self-end mb-2">
                                    <input
                                        :id="`${id}-all`"
                                        v-model="allCollections"
                                        class="form-check-input"
                                        type="checkbox"
                                        @change="load(1)"
                                    />
                                    <label class="form-check-label" :for="`${id}-all`">Prikaži sve kolekcije</label>
                                </div>
                                <button type="submit" class="adm-btn adm-btn--ghost">Traži</button>
                            </form>

                            <p v-if="loading" role="status">Učitavanje...</p>
                            <p v-else-if="loadError" class="text-danger" role="alert">{{ loadError }}</p>
                            <p v-else-if="!items.length" class="adm-empty">
                                Nema slika u ovoj kolekciji. Otpremite novu ispod.
                            </p>
                            <ul
                                v-else
                                class="adm-media-picker__grid list-unstyled"
                                :aria-label="`Slike za izbor: ${label}`"
                            >
                                <li v-for="item in items" :key="item.id">
                                    <button
                                        type="button"
                                        class="adm-media-picker__item"
                                        :class="{ 'is-selected': item.id === modelValue }"
                                        :aria-pressed="item.id === modelValue ? 'true' : 'false'"
                                        @click="choose(item)"
                                    >
                                        <img
                                            :src="item.thumb"
                                            :alt="item.alt.sr || `Slika #${item.id} bez opisa`"
                                            loading="lazy"
                                        />
                                        <span class="small">
                                            {{ item.alt.sr || 'Bez alt teksta' }}
                                            <span v-if="item.is_demo" class="adm-pill adm-pill--demo ms-1">DEMO</span>
                                        </span>
                                    </button>
                                </li>
                            </ul>
                            <nav
                                v-if="lastPage > 1"
                                class="d-flex gap-2 align-items-center mt-3"
                                aria-label="Stranice biblioteke"
                            >
                                <button
                                    type="button"
                                    class="adm-btn adm-btn--ghost adm-btn--sm"
                                    :disabled="page <= 1"
                                    @click="load(page - 1)"
                                >
                                    Prethodna
                                </button>
                                <span class="small">Strana {{ page }} od {{ lastPage }}</span>
                                <button
                                    type="button"
                                    class="adm-btn adm-btn--ghost adm-btn--sm"
                                    :disabled="page >= lastPage"
                                    @click="load(page + 1)"
                                >
                                    Sledeća
                                </button>
                            </nav>

                            <section class="adm-card mt-4" :aria-labelledby="`${id}-upload`">
                                <h3 :id="`${id}-upload`" class="h6">Otpremi novu sliku u kolekciju</h3>
                                <MediaUploader
                                    :id="`${id}-uploader`"
                                    mode="json"
                                    :collection="collection"
                                    :multiple="false"
                                    @uploaded="uploaded"
                                />
                                <p class="small text-muted mt-2 mb-0">
                                    Alternativni tekst i autora dopunite kasnije u biblioteci medija.
                                </p>
                            </section>
                        </div>
                    </div>
                </div>
            </div>
        </Teleport>
    </div>
</template>

<script lang="ts">
import { defineComponent, markRaw, type PropType } from 'vue';
import type { Modal } from 'bootstrap';
import MediaUploader, { type MediaItem } from './MediaUploader.vue';

export interface MediaPreview {
    id: number;
    url: string;
    alt: string;
}

interface PickerResponse {
    data: MediaItem[];
    meta: { current_page: number; last_page: number };
}

/**
 * Picks one image from the media library (GET admin.media.picker, JSON) or
 * uploads a new one into the given collection. v-model is the media id.
 * The dialog uses Bootstrap's Modal (focus trap, Escape, backdrop).
 */
export default defineComponent({
    name: 'MediaPicker',
    components: { MediaUploader },
    props: {
        id: { type: String, required: true },
        label: { type: String, required: true },
        modelValue: { type: Number as PropType<number | null>, default: null },
        preview: { type: Object as PropType<MediaPreview | null>, default: null },
        collection: { type: String, required: true },
        error: { type: String, default: '' },
        hint: { type: String, default: '' },
    },
    emits: ['update:modelValue'],
    data() {
        return {
            modal: null as Modal | null,
            items: [] as MediaItem[],
            selected: null as MediaItem | null,
            q: '',
            allCollections: false,
            page: 1,
            lastPage: 1,
            loading: false,
            loadError: '',
        };
    },
    computed: {
        current(): { thumb: string; alt: { sr: string | null } } | null {
            if (this.modelValue === null) return null;
            if (this.selected && this.selected.id === this.modelValue) return this.selected;
            if (this.preview && this.preview.id === this.modelValue)
                return { thumb: this.preview.url, alt: { sr: this.preview.alt } };
            return null;
        },
    },
    beforeUnmount() {
        this.modal?.dispose();
    },
    methods: {
        async open(): Promise<void> {
            if (!this.modal) {
                const { default: ModalClass } = await import('bootstrap/js/dist/modal');
                this.modal = markRaw(new ModalClass(this.$refs.modal as HTMLElement));
            }
            this.modal.show();
            void this.load(1);
        },
        async load(page: number): Promise<void> {
            this.loading = true;
            this.loadError = '';
            const params: Record<string, string | number> = { page };
            if (!this.allCollections) params.collection = this.collection;
            if (this.q.trim()) params.q = this.q.trim();
            try {
                const response = await fetch(this.$route('admin.media.picker', params), {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });
                if (!response.ok) throw new Error(String(response.status));
                const json = (await response.json()) as PickerResponse;
                this.items = json.data;
                this.page = json.meta.current_page;
                this.lastPage = json.meta.last_page;
            } catch {
                this.loadError = 'Biblioteka nije mogla da se učita. Osvežite stranicu i pokušajte ponovo.';
            } finally {
                this.loading = false;
            }
        },
        choose(item: MediaItem): void {
            this.selected = item;
            this.$emit('update:modelValue', item.id);
            this.modal?.hide();
        },
        uploaded(items: MediaItem[]): void {
            const first = items[0];
            if (first) this.choose(first);
        },
        clear(): void {
            this.selected = null;
            this.$emit('update:modelValue', null);
        },
    },
});
</script>

<style scoped>
.adm-media-picker__preview {
    display: grid;
    place-items: center;
    width: 160px;
    aspect-ratio: 4 / 3;
    overflow: hidden;
    background: #f3f3f3;
    border: 1px solid #d9d9d9;
    border-radius: 6px;
}

.adm-media-picker__preview img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.adm-media-picker__grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
    gap: 0.75rem;
    margin: 0;
}

.adm-media-picker__item {
    display: grid;
    gap: 0.35rem;
    width: 100%;
    padding: 0.4rem;
    text-align: left;
    background: #fff;
    border: 2px solid #d9d9d9;
    border-radius: 6px;
}

.adm-media-picker__item img {
    width: 100%;
    aspect-ratio: 4 / 3;
    object-fit: cover;
    border-radius: 4px;
}

.adm-media-picker__item:hover,
.adm-media-picker__item:focus-visible {
    border-color: #262626;
}

.adm-media-picker__item.is-selected {
    border-color: #f47720;
    box-shadow: 0 0 0 2px #f47720;
}
</style>
