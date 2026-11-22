<template>
    <AdminLayout title="Dnevnik aktivnosti">
        <p class="small text-muted">
            Evidencija izmena u CMS-u. Tekstovi poruka i žalbi, e-adrese, telefoni i IP adrese se ovde nikada ne
            prikazuju. Zapisi se automatski brišu posle isteka roka čuvanja.
        </p>

        <form class="adm-toolbar adm-form" role="search" @submit.prevent="applyFilters">
            <div>
                <label class="form-label" for="f-action">Radnja</label>
                <select id="f-action" v-model="action" class="form-select">
                    <option value="">Sve radnje</option>
                    <option v-for="item in actions" :key="item" :value="item">{{ item }}</option>
                </select>
            </div>
            <div>
                <label class="form-label" for="f-user">Korisnik</label>
                <select id="f-user" v-model="user" class="form-select">
                    <option value="">Svi korisnici</option>
                    <option v-for="item in users" :key="item.id" :value="String(item.id)">{{ item.name }}</option>
                </select>
            </div>
            <button type="submit" class="adm-btn adm-btn--ghost">Primeni</button>
        </form>

        <div class="adm-card">
            <div v-if="logs.data.length" class="adm-table-wrap">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th scope="col">Vreme</th>
                            <th scope="col">Korisnik</th>
                            <th scope="col">Radnja</th>
                            <th scope="col">Zapis</th>
                            <th scope="col">Opis</th>
                            <th scope="col">Detalji</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="log in logs.data" :key="log.id">
                            <td class="tabular text-nowrap">{{ log.created_at }}</td>
                            <td>{{ log.user || 'Sistem' }}</td>
                            <td>
                                <code>{{ log.action }}</code>
                            </td>
                            <td>{{ log.subject || '-' }}</td>
                            <td>{{ log.description || '-' }}</td>
                            <td>
                                <dl v-if="Object.keys(log.properties).length" class="small mb-0">
                                    <template v-for="(value, key) in log.properties" :key="key">
                                        <dt class="d-inline fw-semibold">{{ key }}:</dt>
                                        <dd class="d-inline ms-1 me-2">{{ value }}</dd>
                                    </template>
                                </dl>
                                <span v-else class="text-muted">-</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p v-else class="adm-empty mb-0">Nema zapisa za izabrane filtere.</p>
            <AdminPagination :links="logs.links" />
        </div>
    </AdminLayout>
</template>

<script lang="ts">
import { router } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AdminPagination, { type PaginatorLink } from '@/components/admin/AdminPagination.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';

interface LogRow {
    id: number;
    created_at: string | null;
    user: string | null;
    action: string;
    subject: string | null;
    description: string | null;
    properties: Record<string, string>;
}

export default defineComponent({
    name: 'AdminActivityIndex',
    components: { AdminLayout, AdminPagination },
    props: {
        logs: { type: Object as PropType<{ data: LogRow[]; links: PaginatorLink[] }>, required: true },
        filters: { type: Object as PropType<{ action: string | null; user: number | string | null }>, required: true },
        actions: { type: Array as PropType<string[]>, required: true },
        users: { type: Array as PropType<{ id: number; name: string }[]>, required: true },
    },
    data() {
        return {
            action: this.filters.action ?? '',
            user: this.filters.user ? String(this.filters.user) : '',
        };
    },
    methods: {
        applyFilters(): void {
            const query: Record<string, string> = {};
            if (this.action) query.action = this.action;
            if (this.user) query.user = this.user;
            router.get(this.$route('admin.activity.index'), query, { preserveState: true, replace: true });
        },
    },
});
</script>
