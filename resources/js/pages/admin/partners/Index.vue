<template>
    <AdminLayout title="Partneri">
        <template #actions>
            <Link :href="$route('admin.partners.create')" class="adm-btn adm-btn--primary">Novi partner</Link>
        </template>

        <form class="adm-toolbar adm-form" role="search" @submit.prevent="search">
            <div>
                <label class="form-label" for="q">Pretraga</label>
                <input id="q" v-model="q" type="search" class="form-control" placeholder="Naziv partnera" />
            </div>
            <button type="submit" class="adm-btn adm-btn--ghost">Traži</button>
        </form>

        <div class="adm-card">
            <div v-if="partners.data.length" class="adm-table-wrap">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th scope="col">Logo</th>
                            <th scope="col">Naziv</th>
                            <th scope="col">Status</th>
                            <th scope="col">Prevod</th>
                            <th scope="col" class="text-end">Redosled</th>
                            <th scope="col"><span class="visually-hidden">Akcije</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="partner in partners.data" :key="partner.id">
                            <td>
                                <img
                                    v-if="partner.logo"
                                    :src="partner.logo"
                                    alt=""
                                    width="64"
                                    height="40"
                                    class="object-fit-contain"
                                />
                                <span v-else class="small text-muted">Bez logotipa</span>
                            </td>
                            <td>
                                <Link :href="$route('admin.partners.edit', partner.id)">{{ partner.name }}</Link>
                                <span v-if="partner.is_demo" class="adm-pill adm-pill--demo ms-2">DEMO</span>
                            </td>
                            <td><StatusPill :status="partner.status" /></td>
                            <td><StatusPill :status="partner.translation" kind="translation" /></td>
                            <td class="text-end tabular">{{ partner.sort_order }}</td>
                            <td class="text-end">
                                <ConfirmAction
                                    label="Obriši"
                                    title="Brisanje partnera"
                                    :message="`Obrisati partnera: ${partner.name}?`"
                                    confirm-label="Obriši"
                                    :url="$route('admin.partners.destroy', partner.id)"
                                />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p v-else class="adm-empty mb-0">Nema partnera za prikaz.</p>
            <AdminPagination :links="partners.links" />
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

interface PartnerRow {
    id: number;
    name: string;
    logo: string | null;
    status: string;
    is_demo: boolean;
    translation: string;
    sort_order: number;
}

export default defineComponent({
    name: 'AdminPartnerIndex',
    components: { AdminLayout, AdminPagination, ConfirmAction, Link, StatusPill },
    props: {
        partners: { type: Object as PropType<{ data: PartnerRow[]; links: PaginatorLink[] }>, required: true },
        filters: { type: Object as PropType<{ q: string }>, required: true },
    },
    data() {
        return { q: this.filters.q };
    },
    methods: {
        search(): void {
            router.get(this.$route('admin.partners.index'), this.q ? { q: this.q } : {}, {
                preserveState: true,
                replace: true,
            });
        },
    },
});
</script>
