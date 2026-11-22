<template>
    <AdminLayout :title="faq ? 'Izmena pitanja' : 'Novo pitanje'">
        <template #actions>
            <Link :href="$route('admin.faqs.index')" class="adm-btn adm-btn--ghost">Nazad na listu</Link>
        </template>

        <form class="adm-form row g-3" novalidate @submit.prevent="submit">
            <div class="col-xl-8">
                <section class="adm-card">
                    <h2>Sadržaj</h2>
                    <div class="d-grid gap-3">
                        <TranslatableField
                            id="question"
                            v-model="form.question"
                            name="question"
                            label="Pitanje"
                            :errors="errors"
                            :maxlength="300"
                            required
                        />
                        <TranslatableField
                            id="answer"
                            v-model="form.answer"
                            name="answer"
                            label="Odgovor"
                            type="textarea"
                            :rows="6"
                            :errors="errors"
                            :maxlength="3000"
                            required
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
                        <div>
                            <label class="form-label" for="category">Kategorija</label>
                            <input
                                id="category"
                                v-model="form.category"
                                type="text"
                                class="form-control"
                                maxlength="60"
                            />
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
                    </div>
                </section>
                <TranslationReview
                    id="faq-tr"
                    v-model="form.english_confirmed"
                    :status="faq?.translation_status ?? 'needs_translation'"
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

interface FaqPayload {
    id: number;
    question: Translations;
    answer: Translations;
    category: string | null;
    sort_order: number;
    status: string;
    translation_status: string;
}

export default defineComponent({
    name: 'AdminFaqForm',
    components: { AdminLayout, Link, TranslatableField, TranslationReview },
    props: {
        faq: { type: Object as PropType<FaqPayload | null>, default: null },
        providerConfigured: { type: Boolean, default: false },
    },
    data() {
        return {
            processing: false,
            form: {
                question: { sr: this.faq?.question.sr ?? '', en: this.faq?.question.en ?? '' } as Translations,
                answer: { sr: this.faq?.answer.sr ?? '', en: this.faq?.answer.en ?? '' } as Translations,
                category: this.faq?.category ?? '',
                sort_order: this.faq?.sort_order ?? 0,
                status: this.faq?.status ?? 'draft',
                english_confirmed: false,
            },
        };
    },
    computed: {
        errors(): Record<string, string> {
            return (this.$page.props.errors ?? {}) as Record<string, string>;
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
            if (this.faq) {
                router.put(this.$route('admin.faqs.update', this.faq.id), this.form, options);
            } else {
                router.post(this.$route('admin.faqs.store'), this.form, options);
            }
        },
    },
});
</script>
