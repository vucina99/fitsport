<template>
    <AdminLayout title="Poruke">
        <form class="adm-toolbar adm-form" role="search" @submit.prevent="search">
            <div>
                <label class="form-label" for="q">Pretraga</label>
                <input id="q" v-model="form.q" type="search" class="form-control" placeholder="Ime, e-pošta ili tema" />
            </div>
            <div>
                <label class="form-label" for="status">Status</label>
                <select id="status" v-model="form.status" class="form-select">
                    <option value="">Sve</option>
                    <option value="new">Nove</option>
                    <option value="read">Pročitane</option>
                    <option value="archived">Arhivirane</option>
                </select>
            </div>
            <button type="submit" class="adm-btn adm-btn--ghost">Primeni</button>
        </form>

        <div class="adm-card">
            <div v-if="messages.data.length" class="adm-table-wrap">
                <table class="adm-table">
                    <caption class="visually-hidden">
                        Poruke sa kontakt forme, najnovije prve
                    </caption>
                    <thead>
                        <tr>
                            <th scope="col">Status</th>
                            <th scope="col">Pošiljalac</th>
                            <th scope="col">Tema</th>
                            <th scope="col">Lokacija</th>
                            <th scope="col">Primljeno</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="message in messages.data"
                            :key="message.id"
                            :class="{ 'fw-semibold': message.status === 'new' }"
                        >
                            <td><StatusPill :status="message.status" /></td>
                            <td>
                                <Link :href="$route('admin.messages.show', message.id)">{{ message.name }}</Link>
                                <div class="small text-muted">{{ message.email }}</div>
                            </td>
                            <td>{{ message.subject || '(bez teme)' }}</td>
                            <td>{{ message.location || '-' }}</td>
                            <td class="tabular text-nowrap">{{ message.received_at }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p v-else class="adm-empty mb-0">Nema poruka za prikaz.</p>
            <AdminPagination :links="messages.links" />
        </div>

        <p class="small text-muted mt-3 mb-0">
            Zaštita podataka: poruke se automatski brišu {{ retentionMonths }} meseci nakon prijema. Ne prosleđujte
            lične podatke van ovog panela.
        </p>
    </AdminLayout>
</template>

<script lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AdminPagination, { type PaginatorLink } from '@/components/admin/AdminPagination.vue';
import StatusPill from '@/components/admin/StatusPill.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';

interface MessageRow {
    id: number;
    name: string;
    email: string;
    subject: string | null;
    location: string | null;
    status: string;
    received_at: string | null;
}

export default defineComponent({
    name: 'AdminMessageIndex',
    components: { AdminLayout, AdminPagination, Link, StatusPill },
    props: {
        messages: { type: Object as PropType<{ data: MessageRow[]; links: PaginatorLink[] }>, required: true },
        filters: { type: Object as PropType<{ q: string; status: string }>, required: true },
        retentionMonths: { type: Number, required: true },
    },
    data() {
        return { form: { ...this.filters } };
    },
    methods: {
        search(): void {
            const query = Object.fromEntries(Object.entries(this.form).filter(([, value]) => value !== ''));
            router.get(this.$route('admin.messages.index'), query, { preserveState: true, replace: true });
        },
    },
});
</script>
