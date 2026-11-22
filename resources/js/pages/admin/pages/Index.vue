<template>
    <AdminLayout title="Stranice">
        <p class="small text-muted">
            Stranice sajta su unapred određene, pa se ne mogu dodavati ni brisati. Ovde menjate tekstove, SEO podatke i
            objavu.
        </p>
        <div class="adm-card">
            <div v-if="pages.length" class="adm-table-wrap">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th scope="col">Stranica</th>
                            <th scope="col">Naslov (SR)</th>
                            <th scope="col">Status</th>
                            <th scope="col">Prevod</th>
                            <th scope="col">Indeksiranje</th>
                            <th scope="col"><span class="visually-hidden">Akcije</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="page in pages" :key="page.id">
                            <td>
                                <Link :href="$route('admin.pages.edit', page.key)">{{ page.label }}</Link>
                                <span v-if="page.legal_draft" class="adm-pill adm-pill--warn ms-2"
                                    >Čeka pravno odobrenje</span
                                >
                            </td>
                            <td>{{ plainTitle(page.title) }}</td>
                            <td><StatusPill :status="page.status" /></td>
                            <td><StatusPill :status="page.translation" kind="translation" /></td>
                            <td>{{ page.is_indexable ? 'Da' : 'Ne (noindex)' }}</td>
                            <td class="text-end">
                                <a
                                    v-if="page.public_url"
                                    :href="page.public_url"
                                    target="_blank"
                                    rel="noopener"
                                    class="adm-btn adm-btn--ghost adm-btn--sm"
                                >
                                    Pregled<span class="visually-hidden"> (otvara se u novom prozoru)</span>
                                </a>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p v-else class="adm-empty mb-0">Nema stranica. Pokrenite seeder sadržaja.</p>
        </div>
    </AdminLayout>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import StatusPill from '@/components/admin/StatusPill.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';

interface PageRow {
    id: number;
    key: string;
    label: string;
    title: string;
    status: string;
    translation: string;
    is_indexable: boolean;
    legal_draft: boolean;
    public_url: string | null;
}

export default defineComponent({
    name: 'AdminPageIndex',
    components: { AdminLayout, Link, StatusPill },
    props: {
        pages: { type: Array as PropType<PageRow[]>, required: true },
    },
    methods: {
        plainTitle(title: string): string {
            return title.replace(/\|/g, ' ');
        },
    },
});
</script>
