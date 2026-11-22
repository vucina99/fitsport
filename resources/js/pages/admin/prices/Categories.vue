<template>
    <AdminLayout title="Kategorije cena">
        <template #actions>
            <Link :href="$route('admin.prices.index')" class="adm-btn adm-btn--ghost">Nazad na cenovnik</Link>
        </template>

        <div class="row g-3">
            <div class="col-xl-7">
                <section class="adm-card" aria-labelledby="cat-list">
                    <h2 id="cat-list">Postojeće kategorije</h2>
                    <div v-if="categories.length" class="adm-table-wrap">
                        <table class="adm-table">
                            <thead>
                                <tr>
                                    <th scope="col">Naziv (SR)</th>
                                    <th scope="col">Naziv (EN)</th>
                                    <th scope="col">Slug</th>
                                    <th scope="col" class="text-end">Cena</th>
                                    <th scope="col"><span class="visually-hidden">Akcije</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="item in categories"
                                    :key="item.id"
                                    :class="{ 'table-active': editingId === item.id }"
                                >
                                    <td>{{ item.name.sr }}</td>
                                    <td>{{ item.name.en || '-' }}</td>
                                    <td>
                                        <code>{{ item.slug }}</code>
                                    </td>
                                    <td class="text-end tabular">{{ item.plans_count }}</td>
                                    <td class="text-end text-nowrap">
                                        <button
                                            type="button"
                                            class="adm-btn adm-btn--ghost adm-btn--sm"
                                            @click="edit(item)"
                                        >
                                            Izmeni
                                        </button>
                                        <ConfirmAction
                                            v-if="item.plans_count === 0"
                                            class="ms-1"
                                            label="Obriši"
                                            title="Brisanje kategorije"
                                            :message="`Obrisati kategoriju: ${item.name.sr}?`"
                                            confirm-label="Obriši"
                                            :url="$route('admin.price-categories.destroy', item.id)"
                                        />
                                        <span v-else class="small text-muted ms-1">Ima cene, ne može se obrisati</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p v-else class="adm-empty mb-0">Još nema kategorija.</p>
                </section>
            </div>
            <div class="col-xl-5">
                <form class="adm-card adm-form" novalidate aria-labelledby="cat-form" @submit.prevent="submit">
                    <h2 id="cat-form">{{ editingId ? 'Izmena kategorije' : 'Nova kategorija' }}</h2>
                    <div class="d-grid gap-3">
                        <div>
                            <label class="form-label" for="cat-slug"
                                >Slug <span class="text-danger" aria-hidden="true">*</span></label
                            >
                            <input
                                id="cat-slug"
                                v-model="form.slug"
                                type="text"
                                class="form-control"
                                maxlength="80"
                                :class="{ 'is-invalid': errors.slug }"
                                required
                            />
                            <div v-if="errors.slug" class="invalid-feedback">{{ errors.slug }}</div>
                            <div v-else class="form-text">Mala slova, brojevi i crtice, na primer "clanarine".</div>
                        </div>
                        <TranslatableField
                            id="cat-name"
                            v-model="form.name"
                            name="name"
                            label="Naziv"
                            :errors="errors"
                            :maxlength="120"
                            required
                            hint="Oba jezika su obavezna."
                        />
                        <TranslatableField
                            id="cat-desc"
                            v-model="form.description"
                            name="description"
                            label="Opis"
                            type="textarea"
                            :rows="2"
                            :errors="errors"
                            :maxlength="500"
                        />
                        <div>
                            <label class="form-label" for="cat-sort">Redosled</label>
                            <input
                                id="cat-sort"
                                v-model.number="form.sort_order"
                                type="number"
                                min="0"
                                class="form-control"
                                :class="{ 'is-invalid': errors.sort_order }"
                            />
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="adm-btn adm-btn--primary" :disabled="processing">
                                {{ editingId ? 'Sačuvaj izmene' : 'Dodaj kategoriju' }}
                            </button>
                            <button v-if="editingId" type="button" class="adm-btn adm-btn--ghost" @click="reset">
                                Odustani
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>

<script lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import ConfirmAction from '@/components/admin/ConfirmAction.vue';
import TranslatableField, { type Translations } from '@/components/admin/TranslatableField.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';

interface CategoryRow {
    id: number;
    slug: string;
    name: Translations;
    description: Translations;
    sort_order: number;
    plans_count: number;
}

function emptyForm() {
    return {
        slug: '',
        name: { sr: '', en: '' } as Translations,
        description: { sr: '', en: '' } as Translations,
        sort_order: 0,
    };
}

export default defineComponent({
    name: 'AdminPriceCategories',
    components: { AdminLayout, ConfirmAction, Link, TranslatableField },
    props: {
        categories: { type: Array as PropType<CategoryRow[]>, required: true },
    },
    data() {
        return { processing: false, editingId: null as number | null, form: emptyForm() };
    },
    computed: {
        errors(): Record<string, string> {
            return (this.$page.props.errors ?? {}) as Record<string, string>;
        },
    },
    methods: {
        edit(item: CategoryRow): void {
            this.editingId = item.id;
            this.form = {
                slug: item.slug,
                name: { sr: item.name.sr ?? '', en: item.name.en ?? '' },
                description: { sr: item.description.sr ?? '', en: item.description.en ?? '' },
                sort_order: item.sort_order,
            };
            this.$nextTick(() => document.getElementById('cat-slug')?.focus());
        },
        reset(): void {
            this.editingId = null;
            this.form = emptyForm();
        },
        submit(): void {
            const options = {
                preserveScroll: true,
                onStart: () => (this.processing = true),
                onFinish: () => (this.processing = false),
                onSuccess: () => this.reset(),
            };
            if (this.editingId) {
                router.put(this.$route('admin.price-categories.update', this.editingId), this.form, options);
            } else {
                router.post(this.$route('admin.price-categories.store'), this.form, options);
            }
        },
    },
});
</script>
