<template>
    <AdminLayout title="SEO i preusmerenja">
        <section class="adm-card" aria-labelledby="seo-overview-title">
            <h2 id="seo-overview-title">Pregled indeksiranja</h2>
            <div class="adm-stats">
                <div class="adm-stat adm-stat--text" :class="{ 'is-alert': !seoOverview.allow_indexing }">
                    <span>Indeksiranje sajta</span>
                    <strong>{{ seoOverview.allow_indexing ? 'Uključeno' : 'Isključeno' }}</strong>
                </div>
                <div class="adm-stat">
                    <span>Indeksirane lokacije</span>
                    <strong>{{ seoOverview.indexable_locations }} / {{ seoOverview.total_locations }}</strong>
                </div>
                <div class="adm-stat">
                    <span>Demo lokacije (noindex)</span>
                    <strong>{{ seoOverview.demo_locations }}</strong>
                </div>
                <div class="adm-stat">
                    <span>Indeksirane stranice</span>
                    <strong>{{ seoOverview.indexable_pages }} / {{ seoOverview.total_pages }}</strong>
                </div>
            </div>
            <p class="small mt-3 mb-1">
                Indeksiranje celog sajta se uključuje promenljivom okruženja <code>SEO_ALLOW_INDEXING</code> na serveru,
                ne iz CMS-a. Kada je isključeno, sve stranice šalju noindex.
            </p>
            <p class="small mb-0">
                <a :href="seoOverview.sitemap_url" target="_blank" rel="noopener"
                    >Mapa sajta (sitemap.xml)<span class="visually-hidden"> (novi prozor)</span></a
                >
                <span aria-hidden="true"> · </span>
                <a :href="seoOverview.robots_url" target="_blank" rel="noopener"
                    >robots.txt<span class="visually-hidden"> (novi prozor)</span></a
                >
            </p>
        </section>

        <section class="adm-card" aria-labelledby="redirect-new-title">
            <h2 id="redirect-new-title">Novo preusmerenje</h2>
            <p class="small text-muted">
                Stare adrese sa prethodnog sajta usmerite direktno na krajnju stranicu (bez lanaca). Za trajno
                preseljene stranice koristite 301.
            </p>
            <form class="adm-form row g-2 align-items-end" novalidate @submit.prevent="create">
                <div class="col-md-4">
                    <label class="form-label" for="new-from">Stara putanja</label>
                    <input
                        id="new-from"
                        v-model="draft.from_path"
                        type="text"
                        class="form-control"
                        placeholder="/stara-stranica"
                        :class="{ 'is-invalid': creating && errors.from_path }"
                    />
                    <div v-if="creating && errors.from_path" class="invalid-feedback">{{ errors.from_path }}</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="new-to">Odredište</label>
                    <input
                        id="new-to"
                        v-model="draft.to_path"
                        type="text"
                        class="form-control"
                        placeholder="/kontakt"
                        :class="{ 'is-invalid': creating && errors.to_path }"
                    />
                    <div v-if="creating && errors.to_path" class="invalid-feedback">{{ errors.to_path }}</div>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="new-code">Tip</label>
                    <select id="new-code" v-model.number="draft.status_code" class="form-select">
                        <option :value="301">301 trajno</option>
                        <option :value="302">302 privremeno</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="adm-btn adm-btn--primary w-100" :disabled="processing">Dodaj</button>
                </div>
            </form>
        </section>

        <section class="adm-card" aria-labelledby="redirect-list-title">
            <h2 id="redirect-list-title">Postojeća preusmerenja</h2>
            <form class="adm-toolbar adm-form" role="search" @submit.prevent="search">
                <div>
                    <label class="form-label" for="q">Pretraga</label>
                    <input id="q" v-model="q" type="search" class="form-control" placeholder="Putanja" />
                </div>
                <button type="submit" class="adm-btn adm-btn--ghost">Traži</button>
            </form>
            <div v-if="rows.length" class="adm-table-wrap">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th scope="col">Stara putanja</th>
                            <th scope="col">Odredište</th>
                            <th scope="col">Tip</th>
                            <th scope="col">Aktivno</th>
                            <th scope="col" class="text-end">Posete</th>
                            <th scope="col">Poslednja poseta</th>
                            <th scope="col"><span class="visually-hidden">Akcije</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="row in rows" :key="row.id">
                            <td>
                                <label class="visually-hidden" :for="`from-${row.id}`">Stara putanja</label>
                                <input
                                    :id="`from-${row.id}`"
                                    v-model="row.from_path"
                                    type="text"
                                    class="form-control form-control-sm"
                                    :class="{ 'is-invalid': editingId === row.id && errors.from_path }"
                                />
                                <div v-if="editingId === row.id && errors.from_path" class="invalid-feedback">
                                    {{ errors.from_path }}
                                </div>
                            </td>
                            <td>
                                <label class="visually-hidden" :for="`to-${row.id}`">Odredište</label>
                                <input
                                    :id="`to-${row.id}`"
                                    v-model="row.to_path"
                                    type="text"
                                    class="form-control form-control-sm"
                                    :class="{ 'is-invalid': editingId === row.id && errors.to_path }"
                                />
                                <div v-if="editingId === row.id && errors.to_path" class="invalid-feedback">
                                    {{ errors.to_path }}
                                </div>
                            </td>
                            <td>
                                <label class="visually-hidden" :for="`code-${row.id}`">Tip</label>
                                <select
                                    :id="`code-${row.id}`"
                                    v-model.number="row.status_code"
                                    class="form-select form-select-sm"
                                >
                                    <option :value="301">301</option>
                                    <option :value="302">302</option>
                                </select>
                            </td>
                            <td>
                                <input
                                    :id="`active-${row.id}`"
                                    v-model="row.is_active"
                                    class="form-check-input"
                                    type="checkbox"
                                    :aria-label="`Aktivno: ${row.from_path}`"
                                />
                            </td>
                            <td class="text-end tabular">{{ row.hits }}</td>
                            <td class="tabular text-nowrap">{{ row.last_hit_at || '-' }}</td>
                            <td class="text-end text-nowrap">
                                <button
                                    type="button"
                                    class="adm-btn adm-btn--ghost adm-btn--sm"
                                    :disabled="processing"
                                    @click="save(row)"
                                >
                                    Sačuvaj
                                </button>
                                <ConfirmAction
                                    label="Obriši"
                                    title="Brisanje preusmerenja"
                                    :message="`Obrisati preusmerenje ${row.from_path}?`"
                                    confirm-label="Obriši"
                                    :url="$route('admin.redirects.destroy', row.id)"
                                />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p v-else class="adm-empty mb-0">Nema preusmerenja.</p>
            <AdminPagination :links="redirects.links" />
        </section>
    </AdminLayout>
</template>

<script lang="ts">
import { router } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AdminPagination, { type PaginatorLink } from '@/components/admin/AdminPagination.vue';
import ConfirmAction from '@/components/admin/ConfirmAction.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';

interface RedirectRow {
    id: number;
    from_path: string;
    to_path: string;
    status_code: number;
    is_active: boolean;
    hits: number;
    last_hit_at: string | null;
}

interface SeoOverview {
    allow_indexing: boolean;
    indexable_locations: number;
    total_locations: number;
    demo_locations: number;
    indexable_pages: number;
    total_pages: number;
    sitemap_url: string;
    robots_url: string;
}

export default defineComponent({
    name: 'AdminRedirectIndex',
    components: { AdminLayout, AdminPagination, ConfirmAction },
    props: {
        redirects: { type: Object as PropType<{ data: RedirectRow[]; links: PaginatorLink[] }>, required: true },
        filters: { type: Object as PropType<{ q: string }>, required: true },
        seoOverview: { type: Object as PropType<SeoOverview>, required: true },
    },
    data() {
        return {
            q: this.filters.q,
            processing: false,
            creating: false,
            editingId: null as number | null,
            rows: this.redirects.data.map((row) => ({ ...row })),
            draft: { from_path: '', to_path: '', status_code: 301, is_active: true },
        };
    },
    computed: {
        errors(): Record<string, string> {
            return (this.$page.props.errors ?? {}) as Record<string, string>;
        },
    },
    watch: {
        redirects(value: { data: RedirectRow[] }) {
            this.rows = value.data.map((row) => ({ ...row }));
        },
    },
    methods: {
        search(): void {
            router.get(this.$route('admin.redirects.index'), this.q ? { q: this.q } : {}, {
                preserveState: true,
                replace: true,
            });
        },
        create(): void {
            this.creating = true;
            this.editingId = null;
            router.post(this.$route('admin.redirects.store'), this.draft, {
                preserveScroll: true,
                preserveState: true,
                onStart: () => (this.processing = true),
                onFinish: () => (this.processing = false),
                onSuccess: () => {
                    this.draft = { from_path: '', to_path: '', status_code: 301, is_active: true };
                    this.creating = false;
                },
            });
        },
        save(row: RedirectRow): void {
            this.creating = false;
            this.editingId = row.id;
            router.put(
                this.$route('admin.redirects.update', row.id),
                {
                    from_path: row.from_path,
                    to_path: row.to_path,
                    status_code: row.status_code,
                    is_active: row.is_active,
                },
                {
                    preserveScroll: true,
                    preserveState: true,
                    onStart: () => (this.processing = true),
                    onFinish: () => (this.processing = false),
                    onSuccess: () => (this.editingId = null),
                },
            );
        },
    },
});
</script>
