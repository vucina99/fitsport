<template>
    <AdminLayout title="Česta pitanja">
        <template #actions>
            <Link :href="$route('admin.faqs.create')" class="adm-btn adm-btn--primary">Novo pitanje</Link>
        </template>

        <form class="adm-toolbar adm-form" role="search" @submit.prevent="search">
            <div>
                <label class="form-label" for="q">Pretraga</label>
                <input id="q" v-model="q" type="search" class="form-control" placeholder="Tekst pitanja" />
            </div>
            <button type="submit" class="adm-btn adm-btn--ghost">Traži</button>
        </form>

        <div class="adm-card">
            <div v-if="faqs.data.length" class="adm-table-wrap">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th scope="col">Pitanje</th>
                            <th scope="col">Kategorija</th>
                            <th scope="col">Status</th>
                            <th scope="col">Prevod</th>
                            <th scope="col" class="text-end">Redosled</th>
                            <th scope="col"><span class="visually-hidden">Akcije</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="faq in faqs.data" :key="faq.id">
                            <td>
                                <Link :href="$route('admin.faqs.edit', faq.id)">{{ faq.question }}</Link>
                            </td>
                            <td>{{ faq.category || '-' }}</td>
                            <td><StatusPill :status="faq.status" /></td>
                            <td><StatusPill :status="faq.translation" kind="translation" /></td>
                            <td class="text-end tabular">{{ faq.sort_order }}</td>
                            <td class="text-end">
                                <ConfirmAction
                                    label="Obriši"
                                    title="Brisanje pitanja"
                                    :message="`Obrisati pitanje: ${faq.question}?`"
                                    confirm-label="Obriši"
                                    :url="$route('admin.faqs.destroy', faq.id)"
                                />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p v-else class="adm-empty mb-0">Nema pitanja za prikaz.</p>
            <AdminPagination :links="faqs.links" />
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

interface FaqRow {
    id: number;
    question: string;
    category: string | null;
    status: string;
    translation: string;
    sort_order: number;
}

export default defineComponent({
    name: 'AdminFaqIndex',
    components: { AdminLayout, AdminPagination, ConfirmAction, Link, StatusPill },
    props: {
        faqs: { type: Object as PropType<{ data: FaqRow[]; links: PaginatorLink[] }>, required: true },
        filters: { type: Object as PropType<{ q: string }>, required: true },
    },
    data() {
        return { q: this.filters.q };
    },
    methods: {
        search(): void {
            router.get(this.$route('admin.faqs.index'), this.q ? { q: this.q } : {}, {
                preserveState: true,
                replace: true,
            });
        },
    },
});
</script>
