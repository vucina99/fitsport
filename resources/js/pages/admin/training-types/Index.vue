<template>
    <AdminLayout title="Programi treninga">
        <template #actions>
            <Link :href="$route('admin.training-types.create')" class="adm-btn adm-btn--primary">Novi program</Link>
        </template>

        <form class="adm-toolbar adm-form" role="search" @submit.prevent="search">
            <div>
                <label class="form-label" for="q">Pretraga</label>
                <input id="q" v-model="q" type="search" class="form-control" placeholder="Naziv ili slug" />
            </div>
            <button type="submit" class="adm-btn adm-btn--ghost">Traži</button>
        </form>

        <div class="adm-card">
            <div v-if="types.data.length" class="adm-table-wrap">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th scope="col">Naziv</th>
                            <th scope="col">Intenzitet</th>
                            <th scope="col" class="text-end">Trajanje</th>
                            <th scope="col" class="text-end">Termini</th>
                            <th scope="col">Status</th>
                            <th scope="col">Prevod</th>
                            <th scope="col"><span class="visually-hidden">Akcije</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="type in types.data" :key="type.id">
                            <td>
                                <Link :href="$route('admin.training-types.edit', type.slug)">{{ type.name }}</Link>
                                <span v-if="type.is_demo" class="adm-pill adm-pill--demo ms-1">DEMO</span>
                            </td>
                            <td>{{ intensityLabel(type.intensity) }}</td>
                            <td class="text-end tabular">{{ type.duration_minutes }} min</td>
                            <td class="text-end tabular">{{ type.sessions_count }}</td>
                            <td><StatusPill :status="type.status" /></td>
                            <td><StatusPill :status="type.translation" kind="translation" /></td>
                            <td class="text-end">
                                <ConfirmAction
                                    v-if="type.sessions_count === 0"
                                    label="Obriši"
                                    title="Brisanje programa"
                                    :message="`Obrisati program: ${type.name}?`"
                                    confirm-label="Obriši"
                                    :url="$route('admin.training-types.destroy', type.slug)"
                                />
                                <ConfirmAction
                                    v-else-if="type.status === 'published'"
                                    label="Prebaci u nacrt"
                                    title="Sklanjanje programa sa sajta"
                                    :message="`Program ${type.name} ima ${type.sessions_count} termina i ne može se obrisati. Prebaciti ga u nacrt? Termini ostaju sačuvani, ali se program više ne prikazuje na sajtu.`"
                                    confirm-label="Prebaci u nacrt"
                                    method="patch"
                                    :danger="false"
                                    button-class="adm-btn adm-btn--ghost adm-btn--sm"
                                    :url="$route('admin.training-types.draft', type.slug)"
                                />
                                <span v-else class="small text-muted">Ima termine</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p v-else class="adm-empty mb-0">Nema programa za prikaz.</p>
            <AdminPagination :links="types.links" />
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

interface TypeRow {
    id: number;
    slug: string;
    name: string;
    intensity: number;
    duration_minutes: number;
    is_demo: boolean;
    status: string;
    translation: string;
    sessions_count: number;
    sort_order: number;
}

const INTENSITY: Record<number, string> = { 1: 'Nizak', 2: 'Srednji', 3: 'Visok' };

export default defineComponent({
    name: 'AdminTrainingTypeIndex',
    components: { AdminLayout, AdminPagination, ConfirmAction, Link, StatusPill },
    props: {
        types: { type: Object as PropType<{ data: TypeRow[]; links: PaginatorLink[] }>, required: true },
        filters: { type: Object as PropType<{ q: string }>, required: true },
    },
    data() {
        return { q: this.filters.q };
    },
    methods: {
        intensityLabel(value: number): string {
            return INTENSITY[value] ?? String(value);
        },
        search(): void {
            router.get(this.$route('admin.training-types.index'), this.q ? { q: this.q } : {}, {
                preserveState: true,
                replace: true,
            });
        },
    },
});
</script>
