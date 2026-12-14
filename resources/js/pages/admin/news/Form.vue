<template>
    <AdminLayout :title="post ? 'Izmena vesti' : 'Nova vest'">
        <template #actions>
            <a
                v-if="post?.preview_url"
                :href="post.preview_url"
                target="_blank"
                rel="noopener"
                class="adm-btn adm-btn--ghost"
            >
                Pregled na sajtu<span class="visually-hidden"> (otvara se u novom prozoru)</span>
            </a>
            <Link :href="$route('admin.news.index')" class="adm-btn adm-btn--ghost">Nazad na listu</Link>
        </template>

        <form class="adm-form row g-3" novalidate @submit.prevent="submit">
            <div class="col-xl-8">
                <section class="adm-card" aria-labelledby="news-content">
                    <h2 id="news-content">Sadržaj</h2>
                    <div class="d-grid gap-3">
                        <TranslatableField
                            id="title"
                            v-model="form.title"
                            name="title"
                            label="Naslov"
                            :errors="errors"
                            :maxlength="200"
                            required
                        />

                        <fieldset>
                            <legend class="form-label mb-2">Adresa vesti (slug)</legend>
                            <div class="adm-lang-pair">
                                <div v-for="locale in locales" :key="locale">
                                    <label class="form-label" :for="`slug-${locale}`">
                                        Slug <span class="adm-lang-tag">{{ locale.toUpperCase() }}</span>
                                        <span v-if="locale === 'sr'" class="text-danger" aria-hidden="true">*</span>
                                    </label>
                                    <div class="input-group has-validation">
                                        <span class="input-group-text">{{
                                            locale === 'sr' ? '/novosti/' : '/en/news/'
                                        }}</span>
                                        <input
                                            :id="`slug-${locale}`"
                                            v-model="form.slug[locale]"
                                            type="text"
                                            class="form-control"
                                            :class="{
                                                'is-invalid': errors[`slug.${locale}`] || slugFormatError(locale),
                                            }"
                                            maxlength="120"
                                            autocomplete="off"
                                            spellcheck="false"
                                            :aria-describedby="`slug-${locale}-help`"
                                            @input="slugTouched[locale] = true"
                                        />
                                        <button
                                            type="button"
                                            class="btn btn-outline-secondary"
                                            @click="suggest(locale)"
                                        >
                                            Predloži
                                        </button>
                                        <div
                                            v-if="errors[`slug.${locale}`] || slugFormatError(locale)"
                                            class="invalid-feedback"
                                        >
                                            {{ errors[`slug.${locale}`] || slugFormatError(locale) }}
                                        </div>
                                    </div>
                                    <div :id="`slug-${locale}-help`" class="form-text">
                                        Mala slova bez dijakritika, brojevi i crtice. Predlog se pravi iz naslova.
                                    </div>
                                </div>
                            </div>
                        </fieldset>

                        <TranslatableField
                            id="excerpt"
                            v-model="form.excerpt"
                            name="excerpt"
                            label="Kratak opis"
                            type="textarea"
                            :rows="3"
                            :errors="errors"
                            :maxlength="500"
                        />
                        <TranslatableField
                            id="body"
                            v-model="form.body"
                            name="body"
                            label="Tekst vesti"
                            type="rich"
                            :errors="errors"
                        />
                    </div>
                </section>

                <section class="adm-card mt-3" aria-labelledby="news-seo">
                    <h2 id="news-seo">SEO</h2>
                    <p class="small text-muted">Ako ostane prazno, koriste se naslov i kratak opis.</p>
                    <div class="d-grid gap-3">
                        <TranslatableField
                            id="seo_title"
                            v-model="form.seo_title"
                            name="seo_title"
                            label="SEO naslov"
                            :errors="errors"
                            :maxlength="70"
                        />
                        <TranslatableField
                            id="seo_description"
                            v-model="form.seo_description"
                            name="seo_description"
                            label="SEO opis"
                            type="textarea"
                            :rows="2"
                            :errors="errors"
                            :maxlength="170"
                        />
                    </div>
                </section>
            </div>

            <div class="col-xl-4">
                <section class="adm-card" aria-labelledby="news-publish">
                    <h2 id="news-publish">Objava</h2>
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
                                <option value="scheduled">Zakazano</option>
                                <option value="published">Objavljeno</option>
                            </select>
                            <div id="status-help" class="form-text">
                                Objava i zakazivanje su mogući tek kada je engleski prevod odobren. Kada vest prvi put
                                postane javno vidljiva, jednom se šalje pretplatnicima newslettera (demo vesti nikad).
                            </div>
                        </div>
                        <div>
                            <label class="form-label" for="published_at">Datum i vreme objave</label>
                            <input
                                id="published_at"
                                v-model="form.published_at"
                                type="datetime-local"
                                class="form-control"
                                :class="{ 'is-invalid': errors.published_at }"
                                :required="form.status === 'scheduled'"
                                aria-describedby="published-help"
                            />
                            <div v-if="errors.published_at" class="invalid-feedback">{{ errors.published_at }}</div>
                            <div id="published-help" class="form-text">
                                Vreme po Beogradu ({{ timezone }}). Za zakazanu objavu izaberite trenutak u budućnosti;
                                objavljena vest bez datuma dobija trenutno vreme.
                            </div>
                        </div>
                        <div v-if="post && post.status !== 'draft'" class="small" role="status">
                            {{ post.is_live ? 'Vest je trenutno javno vidljiva.' : 'Vest još nije javno vidljiva.' }}
                        </div>
                        <div class="form-check">
                            <input id="is_demo" v-model="form.is_demo" class="form-check-input" type="checkbox" />
                            <label class="form-check-label" for="is_demo"
                                >DEMO sadržaj (primer, mora biti zamenjen)</label
                            >
                        </div>
                        <div class="form-check">
                            <input
                                id="is_indexable"
                                v-model="form.is_indexable"
                                class="form-check-input"
                                type="checkbox"
                                aria-describedby="indexable-help"
                            />
                            <label class="form-check-label" for="is_indexable"
                                >Indeksiranje (vest se prikazuje u Google pretrazi)</label
                            >
                            <div id="indexable-help" class="form-text">
                                Uključite za vesti koje ljudi treba da pronađu preko Google-a. Kratka obaveštenja (npr.
                                praznično radno vreme) ostavite isključena: vest je i dalje vidljiva na sajtu, ali nije
                                u Google-u ni u sitemap-u.
                            </div>
                        </div>
                        <div>
                            <label class="form-label mb-1" for="cover">Naslovna slika</label>
                            <div class="d-flex align-items-start gap-3">
                                <div class="adm-cover-preview" :class="{ 'border-danger': errors.cover }">
                                    <img v-if="coverPreview" :src="coverPreview" alt="" />
                                    <span v-else class="small text-muted">Nema slike</span>
                                </div>
                                <div class="d-grid gap-2">
                                    <input
                                        id="cover"
                                        ref="cover"
                                        type="file"
                                        class="form-control"
                                        :class="{ 'is-invalid': errors.cover }"
                                        accept="image/jpeg,image/png,image/webp"
                                        aria-describedby="cover-help"
                                        @change="pickCover"
                                    />
                                    <div v-if="post?.cover && !form.cover" class="form-check">
                                        <input
                                            id="remove_cover"
                                            v-model="form.remove_cover"
                                            class="form-check-input"
                                            type="checkbox"
                                        />
                                        <label class="form-check-label" for="remove_cover">Ukloni naslovnu sliku</label>
                                    </div>
                                </div>
                            </div>
                            <div v-if="errors.cover" class="invalid-feedback d-block">{{ errors.cover }}</div>
                            <div id="cover-help" class="form-text">
                                JPG, PNG ili WebP. Slika se seče na format 16:9, a naslov vesti služi kao njen opis.
                            </div>
                        </div>
                    </div>
                </section>
                <TranslationReview
                    id="news-tr"
                    v-model="form.english_confirmed"
                    :status="post?.translation_status ?? 'needs_translation'"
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
import { SLUG_PATTERN, slugify } from '@/components/admin/slug';
import AdminLayout from '@/layouts/AdminLayout.vue';

type Locale = 'sr' | 'en';

interface NewsPayload {
    id: number;
    title: Translations;
    slug: Translations;
    excerpt: Translations;
    body: Translations;
    seo_title: Translations;
    seo_description: Translations;
    cover: { url: string; alt: string } | null;
    published_at: string | null;
    status: string;
    is_demo: boolean;
    is_indexable: boolean;
    is_live: boolean;
    translation_status: string;
    preview_url: string | null;
}

const pair = (value?: Translations): { sr: string; en: string } => ({ sr: value?.sr ?? '', en: value?.en ?? '' });

export default defineComponent({
    name: 'AdminNewsForm',
    components: { AdminLayout, Link, TranslatableField, TranslationReview },
    props: {
        post: { type: Object as PropType<NewsPayload | null>, default: null },
        providerConfigured: { type: Boolean, default: false },
        timezone: { type: String, default: 'Europe/Belgrade' },
    },
    data() {
        return {
            processing: false,
            /** Object URL of the newly picked cover, shown until the form is saved. */
            pickedCoverUrl: '',
            locales: ['sr', 'en'] as Locale[],
            // Existing slugs are never overwritten automatically (published URLs must stay stable).
            slugTouched: { sr: Boolean(this.post?.slug.sr), en: Boolean(this.post?.slug.en) } as Record<
                Locale,
                boolean
            >,
            form: {
                title: pair(this.post?.title),
                slug: pair(this.post?.slug),
                excerpt: pair(this.post?.excerpt),
                body: pair(this.post?.body),
                seo_title: pair(this.post?.seo_title),
                seo_description: pair(this.post?.seo_description),
                cover: null as File | null,
                remove_cover: false,
                published_at: this.post?.published_at ?? '',
                status: this.post?.status ?? 'draft',
                is_demo: this.post?.is_demo ?? false,
                is_indexable: this.post?.is_indexable ?? false,
                english_confirmed: false,
            },
        };
    },
    computed: {
        errors(): Record<string, string> {
            return (this.$page.props.errors ?? {}) as Record<string, string>;
        },
        coverPreview(): string {
            if (this.pickedCoverUrl) return this.pickedCoverUrl;
            return this.form.remove_cover ? '' : (this.post?.cover?.url ?? '');
        },
    },
    watch: {
        'form.title': {
            deep: true,
            handler(title: { sr: string; en: string }) {
                for (const locale of this.locales) {
                    if (!this.slugTouched[locale]) this.form.slug[locale] = slugify(title[locale]);
                }
            },
        },
    },
    beforeUnmount() {
        if (this.pickedCoverUrl) URL.revokeObjectURL(this.pickedCoverUrl);
    },
    methods: {
        suggest(locale: Locale): void {
            this.form.slug[locale] = slugify(this.form.title[locale]);
            this.slugTouched[locale] = true;
        },
        slugFormatError(locale: Locale): string {
            const value = this.form.slug[locale];
            return value && !SLUG_PATTERN.test(value)
                ? 'Samo mala slova bez dijakritika, brojevi i crtice između reči.'
                : '';
        },
        pickCover(event: Event): void {
            const file = (event.target as HTMLInputElement).files?.[0] ?? null;
            if (this.pickedCoverUrl) URL.revokeObjectURL(this.pickedCoverUrl);
            this.pickedCoverUrl = file ? URL.createObjectURL(file) : '';
            this.form.cover = file;
            if (file) this.form.remove_cover = false;
        },
        clearPickedCover(): void {
            if (this.pickedCoverUrl) URL.revokeObjectURL(this.pickedCoverUrl);
            this.pickedCoverUrl = '';
            this.form.cover = null;
            this.form.remove_cover = false;
            const input = this.$refs.cover as HTMLInputElement | undefined;
            if (input) input.value = '';
        },
        submit(): void {
            const options = {
                preserveScroll: true,
                // A file goes as multipart form data; without one the form stays plain JSON.
                forceFormData: this.form.cover !== null,
                onStart: () => (this.processing = true),
                onFinish: () => (this.processing = false),
                onSuccess: () => {
                    this.form.english_confirmed = false;
                    this.clearPickedCover();
                },
            };
            const data = { ...this.form, published_at: this.form.published_at || null };
            if (this.post) {
                // Multipart requests cannot be PUT in PHP: Laravel reads the method from _method.
                router.post(this.$route('admin.news.update', this.post.id), { ...data, _method: 'put' }, options);
            } else {
                router.post(this.$route('admin.news.store'), data, options);
            }
        },
    },
});
</script>

<style scoped>
.adm-cover-preview {
    display: grid;
    flex: none;
    place-items: center;
    width: 160px;
    aspect-ratio: 16 / 9;
    overflow: hidden;
    background: #f3f3f3;
    border: 1px solid #d9d9d9;
    border-radius: 6px;
}

.adm-cover-preview img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
</style>
