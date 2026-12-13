<template>
    <AdminLayout title="Novosti">
        <template #actions>
            <Link :href="$route('admin.news.create')" class="adm-btn adm-btn--primary">Nova vest</Link>
        </template>

        <form class="adm-toolbar adm-form" role="search" @submit.prevent="search">
            <div>
                <label class="form-label" for="q">Pretraga</label>
                <input id="q" v-model="form.q" type="search" class="form-control" placeholder="Naslov ili slug" />
            </div>
            <div>
                <label class="form-label" for="status">Status</label>
                <select id="status" v-model="form.status" class="form-select">
                    <option value="">Svi</option>
                    <option value="draft">Nacrt</option>
                    <option value="scheduled">Zakazano</option>
                    <option value="published">Objavljeno</option>
                </select>
            </div>
            <div>
                <label class="form-label" for="demo">DEMO</label>
                <select id="demo" v-model="form.demo" class="form-select">
                    <option value="">Sve</option>
                    <option value="1">Samo DEMO</option>
                    <option value="0">Bez DEMO</option>
                </select>
            </div>
            <div>
                <label class="form-label" for="translation">Prevod</label>
                <select id="translation" v-model="form.translation" class="form-select">
                    <option value="">Svi</option>
                    <option v-for="value in translationStatuses" :key="value" :value="value">
                        {{ translationLabel(value) }}
                    </option>
                </select>
            </div>
            <button type="submit" class="adm-btn adm-btn--ghost">Primeni</button>
        </form>

        <div class="adm-card">
            <div v-if="posts.data.length" class="adm-table-wrap">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th scope="col">Naslov</th>
                            <th scope="col">Status</th>
                            <th scope="col">Datum objave</th>
                            <th scope="col">Prevod</th>
                            <th scope="col"><span class="visually-hidden">Akcije</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="post in posts.data" :key="post.id">
                            <td>
                                <Link :href="$route('admin.news.edit', post.id)">{{ post.title }}</Link>
                                <span v-if="post.is_demo" class="adm-pill adm-pill--demo ms-2">DEMO</span>
                                <span v-if="post.is_indexable" class="adm-pill adm-pill--ok ms-2">Google</span>
                                <div class="small text-muted">/novosti/{{ post.slug || '-' }}</div>
                            </td>
                            <td>
                                <StatusPill :status="post.status" />
                                <div v-if="post.status !== 'draft' && !post.is_live" class="small text-muted">
                                    Još nije javno
                                </div>
                            </td>
                            <td class="tabular">{{ post.published_at || '-' }}</td>
                            <td><StatusPill :status="post.translation" kind="translation" /></td>
                            <td class="text-end text-nowrap">
                                <a
                                    v-if="post.preview_url"
                                    :href="post.preview_url"
                                    target="_blank"
                                    rel="noopener"
                                    class="adm-btn adm-btn--ghost adm-btn--sm me-1"
                                >
                                    Pregled<span class="visually-hidden">
                                        vesti {{ post.title }} (otvara se u novom prozoru)</span
                                    >
                                </a>
                                <ConfirmAction
                                    label="Obriši"
                                    title="Brisanje vesti"
                                    :message="`Obrisati vest: ${post.title}?`"
                                    confirm-label="Obriši"
                                    :url="$route('admin.news.destroy', post.id)"
                                />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p v-else class="adm-empty mb-0">Nema vesti za prikaz.</p>
            <AdminPagination :links="posts.links" />
        </div>
    </AdminLayout>
</template>

<script lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AdminPagination, { type PaginatorLink } from '@/components/admin/AdminPagination.vue';
import ConfirmAction from '@/components/admin/ConfirmAction.vue';
import StatusPill from '@/components/admin/StatusPill.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';

interface NewsRow {
    id: number;
    title: string;
    slug: string | null;
    status: string;
    published_at: string | null;
    is_live: boolean;
    is_demo: boolean;
    is_indexable: boolean;
    translation: string;
    preview_url: string | null;
}

interface Filters {
    q: string;
    status: string;
    demo: string;
    translation: string;
}

const TRANSLATION_LABELS: Record<string, string> = {
    approved: 'Odobren',
    needs_translation: 'Potreban prevod',
    machine_draft: 'Mašinski nacrt',
    needs_review: 'Čeka proveru',
};

export default defineComponent({
    name: 'AdminNewsIndex',
    components: { AdminLayout, AdminPagination, ConfirmAction, Link, StatusPill },
    props: {
        posts: { type: Object as PropType<{ data: NewsRow[]; links: PaginatorLink[] }>, required: true },
        filters: { type: Object as PropType<Filters>, required: true },
        translationStatuses: { type: Array as PropType<string[]>, default: () => [] },
    },
    data() {
        return { form: { ...this.filters } as Filters };
    },
    methods: {
        translationLabel(value: string): string {
            return TRANSLATION_LABELS[value] ?? value;
        },
        search(): void {
            const query = Object.fromEntries(Object.entries(this.form).filter(([, value]) => value !== ''));
            router.get(this.$route('admin.news.index'), query, { preserveState: true, replace: true });
        },
    },
});
</script>
