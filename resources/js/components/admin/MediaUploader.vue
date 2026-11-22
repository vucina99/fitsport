<template>
    <form class="adm-form d-grid gap-3" novalidate @submit.prevent="submit">
        <div>
            <label class="form-label" :for="`${id}-files`"
                >Slike (JPG, PNG ili WebP, najviše {{ maxMb }} MB po slici)</label
            >
            <input
                :id="`${id}-files`"
                ref="input"
                type="file"
                class="form-control"
                :class="{ 'is-invalid': fileErrors.length }"
                accept="image/jpeg,image/png,image/webp"
                :multiple="multiple"
                :aria-describedby="`${id}-help`"
                @change="pick"
            />
            <div :id="`${id}-help`" class="form-text">
                Slike se na serveru ponovo kodiraju i dobijaju WebP verzije; podaci o lokaciji iz fotoaparata (EXIF) se
                uklanjaju.
            </div>
            <ul v-if="fileErrors.length" class="invalid-feedback d-block mb-0 ps-3">
                <li v-for="error in fileErrors" :key="error">{{ error }}</li>
            </ul>
        </div>

        <div v-if="collections.length" class="row g-3">
            <div class="col-sm-6">
                <label class="form-label" :for="`${id}-collection`">Kolekcija</label>
                <select :id="`${id}-collection`" v-model="meta.collection" class="form-select">
                    <option v-for="option in collections" :key="option.value" :value="option.value">
                        {{ option.label }}
                    </option>
                </select>
            </div>
            <div class="col-sm-6">
                <label class="form-label" :for="`${id}-location`">Lokacija</label>
                <select :id="`${id}-location`" v-model="meta.location_id" class="form-select">
                    <option :value="null">Bez lokacije</option>
                    <option v-for="location in locations" :key="location.id" :value="location.id">
                        {{ location.name }}
                    </option>
                </select>
            </div>
            <div class="col-sm-6">
                <label class="form-label" :for="`${id}-credit`">Autor fotografije</label>
                <input :id="`${id}-credit`" v-model="meta.credit" type="text" class="form-control" maxlength="255" />
            </div>
            <div class="col-sm-6">
                <label class="form-label" :for="`${id}-license`">Licenca ili dozvola</label>
                <input :id="`${id}-license`" v-model="meta.license" type="text" class="form-control" maxlength="255" />
            </div>
        </div>

        <div class="form-check">
            <input :id="`${id}-demo`" v-model="meta.is_demo" class="form-check-input" type="checkbox" />
            <label class="form-check-label" :for="`${id}-demo`"
                >DEMO slika (privremena, mora biti zamenjena pre objave)</label
            >
        </div>

        <div>
            <button type="submit" class="adm-btn adm-btn--primary" :disabled="processing || !files.length">
                {{ processing ? 'Otpremanje...' : files.length > 1 ? `Otpremi ${files.length} slike` : 'Otpremi' }}
            </button>
        </div>
        <p v-if="status" class="small mb-0" role="status">{{ status }}</p>
    </form>
</template>

<script lang="ts">
import { router } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';

export interface MediaItem {
    id: number;
    url: string;
    thumb: string;
    alt: { sr: string | null; en: string | null };
    width: number | null;
    height: number | null;
    collection: string;
    collection_label: string;
    location_id: number | null;
    is_demo: boolean;
}

export interface Option {
    value: string;
    label: string;
}

const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

/** XSRF token cookie set by Laravel, sent back as a header on fetch requests. */
export function xsrfToken(): string {
    const match = document.cookie.split('; ').find((row) => row.startsWith('XSRF-TOKEN='));
    return match ? decodeURIComponent(match.slice('XSRF-TOKEN='.length)) : '';
}

/**
 * Image upload form. mode "inertia" posts through the Inertia router (media
 * library page, flash message and reload); mode "json" posts with fetch and
 * emits the created items (used inside MediaPicker).
 */
export default defineComponent({
    name: 'MediaUploader',
    props: {
        id: { type: String, default: 'upload' },
        mode: { type: String as PropType<'inertia' | 'json'>, default: 'inertia' },
        collection: { type: String, default: 'general' },
        collections: { type: Array as PropType<Option[]>, default: () => [] },
        locations: { type: Array as PropType<{ id: number; name: string }[]>, default: () => [] },
        maxKb: { type: Number, default: 8192 },
        maxFiles: { type: Number, default: 20 },
        multiple: { type: Boolean, default: true },
    },
    emits: ['uploaded'],
    data() {
        return {
            files: [] as File[],
            clientErrors: [] as string[],
            serverErrors: [] as string[],
            processing: false,
            status: '',
            meta: {
                collection: this.collection,
                location_id: null as number | null,
                credit: '',
                license: '',
                is_demo: false,
            },
        };
    },
    computed: {
        maxMb(): number {
            return Math.floor(this.maxKb / 1024);
        },
        fileErrors(): string[] {
            const pageErrors =
                this.mode === 'inertia' ? ((this.$page.props.errors ?? {}) as Record<string, string>) : {};
            const fromPage = Object.entries(pageErrors)
                .filter(([key]) => key === 'files' || key.startsWith('files.') || key === 'collection')
                .map(([, message]) => message);
            return [...this.clientErrors, ...this.serverErrors, ...fromPage];
        },
    },
    methods: {
        pick(event: Event): void {
            const input = event.target as HTMLInputElement;
            const files = Array.from(input.files ?? []);
            this.clientErrors = [];
            this.serverErrors = [];
            this.status = '';

            if (files.length > this.maxFiles) {
                this.clientErrors.push(`Odjednom možete otpremiti najviše ${this.maxFiles} slika.`);
            }
            for (const file of files) {
                if (!ALLOWED_TYPES.includes(file.type)) {
                    this.clientErrors.push(`${file.name}: dozvoljeni formati su JPG, PNG i WebP.`);
                } else if (file.size > this.maxKb * 1024) {
                    this.clientErrors.push(`${file.name}: slika je veća od ${this.maxMb} MB.`);
                }
            }
            this.files = this.clientErrors.length ? [] : files.slice(0, this.maxFiles);
        },
        reset(): void {
            this.files = [];
            const input = this.$refs.input as HTMLInputElement | undefined;
            if (input) input.value = '';
        },
        payload(): Record<string, string | number | boolean | File[] | null> {
            return {
                files: this.files,
                collection: this.collections.length ? this.meta.collection : this.collection,
                location_id: this.meta.location_id,
                credit: this.meta.credit,
                license: this.meta.license,
                is_demo: this.meta.is_demo,
            };
        },
        submit(): void {
            if (!this.files.length) return;
            if (this.mode === 'json') {
                void this.submitJson();
                return;
            }
            router.post(this.$route('admin.media.store'), this.payload(), {
                forceFormData: true,
                preserveScroll: true,
                onStart: () => (this.processing = true),
                onFinish: () => (this.processing = false),
                onSuccess: () => this.reset(),
            });
        },
        async submitJson(): Promise<void> {
            const data = new FormData();
            this.files.forEach((file, index) => data.append(`files[${index}]`, file));
            data.append('collection', this.collection);
            data.append('is_demo', this.meta.is_demo ? '1' : '0');

            this.processing = true;
            this.serverErrors = [];
            try {
                const response = await fetch(this.$route('admin.media.store'), {
                    method: 'POST',
                    body: data,
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-XSRF-TOKEN': xsrfToken(),
                    },
                });
                const json = (await response.json().catch(() => ({}))) as {
                    data?: MediaItem[];
                    errors?: Record<string, string[]>;
                    message?: string;
                };
                if (!response.ok) {
                    this.serverErrors = json.errors
                        ? Object.values(json.errors).flat()
                        : [json.message || 'Otpremanje nije uspelo.'];
                    return;
                }
                const items = json.data ?? [];
                this.status = items.length === 1 ? 'Slika je otpremljena.' : `Otpremljeno slika: ${items.length}.`;
                this.reset();
                this.$emit('uploaded', items);
            } catch {
                this.serverErrors = ['Veza sa serverom nije uspela. Pokušajte ponovo.'];
            } finally {
                this.processing = false;
            }
        },
    },
});
</script>
