<template>
    <AdminLayout title="Prevodi na čekanju">
        <p class="small text-muted">
            Lista sadržaja čiji engleski tekst još nije odobren. Odobravanje se radi na stranici za izmenu, gde se vide
            oba jezika jedan pored drugog. Automatski prevod nikada nije garantovano tačan i uvek ga proverava urednik.
        </p>

        <form class="adm-toolbar adm-form" role="search" @submit.prevent="applyFilters">
            <div>
                <label class="form-label" for="f-type">Vrsta sadržaja</label>
                <select id="f-type" v-model="type" class="form-select">
                    <option value="">Sve vrste</option>
                    <option v-for="option in types" :key="option.value" :value="option.value">
                        {{ option.label }}
                    </option>
                </select>
            </div>
            <div>
                <label class="form-label" for="f-status">Stanje prevoda</label>
                <select id="f-status" v-model="status" class="form-select">
                    <option value="">Sva stanja</option>
                    <option v-for="option in statuses" :key="option.value" :value="option.value">
                        {{ option.label }}
                    </option>
                </select>
            </div>
            <button type="submit" class="adm-btn adm-btn--ghost">Primeni</button>
        </form>

        <div class="adm-card">
            <p class="small mb-2" aria-live="polite">
                Ukupno na čekanju: <strong>{{ items.total }}</strong>
            </p>
            <div v-if="items.data.length" class="adm-table-wrap">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th scope="col">Vrsta</th>
                            <th scope="col">Naslov (SR)</th>
                            <th scope="col">Prevod</th>
                            <th scope="col">Objava</th>
                            <th scope="col">Izmenjeno</th>
                            <th scope="col"><span class="visually-hidden">Akcije</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in items.data" :key="item.key">
                            <td>{{ item.type_label }}</td>
                            <td>{{ item.title }}</td>
                            <td><StatusPill :status="item.status" kind="translation" /></td>
                            <td><StatusPill v-if="item.content_status" :status="item.content_status" /></td>
                            <td class="tabular text-nowrap">{{ item.updated_at || '-' }}</td>
                            <td class="text-end">
                                <Link
                                    v-if="item.edit_url"
                                    :href="item.edit_url"
                                    class="adm-btn adm-btn--ghost adm-btn--sm"
                                >
                                    Otvori i proveri<span class="visually-hidden">: {{ item.title }}</span>
                                </Link>
                                <span v-else class="small text-muted">Uređivanje još nije dostupno</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p v-else class="adm-empty mb-0">Nema prevoda na čekanju za izabrane filtere.</p>
            <AdminPagination :links="items.links" />
        </div>
    </AdminLayout>
</template>

<script lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AdminPagination, { type PaginatorLink } from '@/components/admin/AdminPagination.vue';
import StatusPill from '@/components/admin/StatusPill.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';

interface QueueRow {
    key: string;
    type: string;
    type_label: string;
    title: string;
    status: string;
    content_status: string | null;
    edit_url: string | null;
    updated_at: string | null;
}

interface Option {
    value: string;
    label: string;
}

export default defineComponent({
    name: 'AdminTranslationQueue',
    components: { AdminLayout, AdminPagination, Link, StatusPill },
    props: {
        items: {
            type: Object as PropType<{ data: QueueRow[]; links: PaginatorLink[]; total: number }>,
            required: true,
        },
        filters: { type: Object as PropType<{ type: string | null; status: string | null }>, required: true },
        types: { type: Array as PropType<Option[]>, required: true },
        statuses: { type: Array as PropType<Option[]>, required: true },
    },
    data() {
        return { type: this.filters.type ?? '', status: this.filters.status ?? '' };
    },
    methods: {
        applyFilters(): void {
            const query: Record<string, string> = {};
            if (this.type) query.type = this.type;
            if (this.status) query.status = this.status;
            router.get(this.$route('admin.translations.index'), query, { preserveState: true, replace: true });
        },
    },
});
</script>
