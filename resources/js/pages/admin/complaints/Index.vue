<template>
    <AdminLayout title="Žalbe i sugestije">
        <nav class="adm-stats mb-3" aria-label="Broj zapisa po statusu">
            <Link
                v-for="status in statuses"
                :key="status.value"
                :href="$route('admin.complaints.index', { status: status.value })"
                class="adm-stat"
                :class="{ 'is-alert': status.value === 'new' && (counts[status.value] ?? 0) > 0 }"
                :aria-current="filters.status === status.value ? 'true' : undefined"
            >
                <strong>{{ counts[status.value] ?? 0 }}</strong>
                <span>{{ status.label }}</span>
            </Link>
        </nav>

        <form class="adm-toolbar adm-form" role="search" @submit.prevent="search">
            <div>
                <label class="form-label" for="q">Pretraga</label>
                <input
                    id="q"
                    v-model="form.q"
                    type="search"
                    class="form-control"
                    placeholder="Broj, e-pošta, tema ili tekst"
                />
            </div>
            <div>
                <label class="form-label" for="status">Status</label>
                <select id="status" v-model="form.status" class="form-select">
                    <option value="">Svi</option>
                    <option v-for="option in statuses" :key="option.value" :value="option.value">
                        {{ option.label }}
                    </option>
                </select>
            </div>
            <div>
                <label class="form-label" for="type">Vrsta</label>
                <select id="type" v-model="form.type" class="form-select">
                    <option value="">Sve</option>
                    <option v-for="option in types" :key="option.value" :value="option.value">
                        {{ option.label }}
                    </option>
                </select>
            </div>
            <div>
                <label class="form-label" for="priority">Prioritet</label>
                <select id="priority" v-model="form.priority" class="form-select">
                    <option value="">Svi</option>
                    <option v-for="option in priorities" :key="option.value" :value="option.value">
                        {{ option.label }}
                    </option>
                </select>
            </div>
            <div>
                <label class="form-label" for="location">Lokacija</label>
                <select id="location" v-model="form.location" class="form-select">
                    <option value="">Sve</option>
                    <option v-for="location in locations" :key="location.id" :value="String(location.id)">
                        {{ location.name }}
                    </option>
                </select>
            </div>
            <button type="submit" class="adm-btn adm-btn--ghost">Primeni</button>
        </form>

        <div class="adm-card">
            <div v-if="complaints.data.length" class="adm-table-wrap">
                <table class="adm-table">
                    <caption class="visually-hidden">
                        Žalbe, sugestije i pohvale, najnovije prve
                    </caption>
                    <thead>
                        <tr>
                            <th scope="col">Broj</th>
                            <th scope="col">Tema</th>
                            <th scope="col">Vrsta</th>
                            <th scope="col">Status</th>
                            <th scope="col">Prioritet</th>
                            <th scope="col">Zaduženje</th>
                            <th scope="col">Primljeno</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="complaint in complaints.data"
                            :key="complaint.id"
                            :class="{ 'fw-semibold': complaint.status === 'new' }"
                        >
                            <td class="tabular text-nowrap">
                                <Link :href="$route('admin.complaints.show', complaint.id)">{{
                                    complaint.reference
                                }}</Link>
                            </td>
                            <td>
                                {{ complaint.subject }}
                                <div v-if="complaint.location" class="small text-muted">{{ complaint.location }}</div>
                            </td>
                            <td>{{ complaint.type_label }}</td>
                            <td><StatusPill :status="complaint.status" /></td>
                            <td>
                                <span class="adm-pill" :class="{ 'adm-pill--alert': complaint.priority === 'high' }">{{
                                    complaint.priority_label
                                }}</span>
                            </td>
                            <td>{{ complaint.assignee || '-' }}</td>
                            <td class="tabular text-nowrap">{{ complaint.received_at }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p v-else class="adm-empty mb-0">Nema zapisa za izabrane filtere.</p>
            <AdminPagination :links="complaints.links" />
        </div>

        <p class="small text-muted mt-3 mb-0">
            Žalbe su poverljive: nisu javno dostupne, ne pojavljuju se u mapi sajta i njihov sadržaj se ne upisuje u
            dnevnike.
        </p>
    </AdminLayout>
</template>

<script lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AdminPagination, { type PaginatorLink } from '@/components/admin/AdminPagination.vue';
import StatusPill from '@/components/admin/StatusPill.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';

interface ComplaintRow {
    id: number;
    reference: string;
    type: string;
    type_label: string;
    subject: string;
    location: string | null;
    status: string;
    priority: string;
    priority_label: string;
    assignee: string | null;
    received_at: string | null;
}

interface Option {
    value: string;
    label: string;
}

interface Filters {
    q: string;
    status: string;
    type: string;
    priority: string;
    location: string;
}

export default defineComponent({
    name: 'AdminComplaintIndex',
    components: { AdminLayout, AdminPagination, Link, StatusPill },
    props: {
        complaints: { type: Object as PropType<{ data: ComplaintRow[]; links: PaginatorLink[] }>, required: true },
        filters: { type: Object as PropType<Filters>, required: true },
        counts: { type: Object as PropType<Record<string, number>>, required: true },
        statuses: { type: Array as PropType<Option[]>, required: true },
        types: { type: Array as PropType<Option[]>, required: true },
        priorities: { type: Array as PropType<Option[]>, required: true },
        locations: { type: Array as PropType<{ id: number; name: string }[]>, default: () => [] },
    },
    data() {
        return { form: { ...this.filters } as Filters };
    },
    methods: {
        search(): void {
            const query = Object.fromEntries(Object.entries(this.form).filter(([, value]) => value !== ''));
            router.get(this.$route('admin.complaints.index'), query, { preserveState: true, replace: true });
        },
    },
});
</script>
