<template>
    <AdminLayout title="Treneri">
        <template #actions>
            <Link :href="$route('admin.trainers.create')" class="adm-btn adm-btn--primary">Novi trener</Link>
        </template>

        <form class="adm-toolbar adm-form" role="search" @submit.prevent="search">
            <div>
                <label class="form-label" for="q">Pretraga</label>
                <input id="q" v-model="q" type="search" class="form-control" placeholder="Ime trenera" />
            </div>
            <button type="submit" class="adm-btn adm-btn--ghost">Traži</button>
        </form>

        <div class="adm-card">
            <div v-if="trainers.data.length" class="adm-table-wrap">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th scope="col"><span class="visually-hidden">Fotografija</span></th>
                            <th scope="col">Ime</th>
                            <th scope="col">Uloga</th>
                            <th scope="col">Status</th>
                            <th scope="col">Prevod</th>
                            <th scope="col"><span class="visually-hidden">Akcije</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="trainer in trainers.data" :key="trainer.id">
                            <td style="width: 56px">
                                <img
                                    v-if="trainer.photo"
                                    :src="trainer.photo"
                                    alt=""
                                    width="44"
                                    height="44"
                                    class="rounded-circle object-fit-cover"
                                    loading="lazy"
                                />
                            </td>
                            <td>
                                <Link :href="$route('admin.trainers.edit', trainer.id)">{{ trainer.name }}</Link>
                                <span v-if="trainer.is_demo" class="adm-pill adm-pill--demo ms-1">DEMO</span>
                            </td>
                            <td>{{ trainer.role || '-' }}</td>
                            <td><StatusPill :status="trainer.status" /></td>
                            <td><StatusPill :status="trainer.translation" kind="translation" /></td>
                            <td class="text-end">
                                <ConfirmAction
                                    label="Obriši"
                                    title="Brisanje trenera"
                                    :message="`Obrisati trenera ${trainer.name}? Njegovi termini ostaju u rasporedu, bez trenera.`"
                                    confirm-label="Obriši"
                                    :url="$route('admin.trainers.destroy', trainer.id)"
                                />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p v-else class="adm-empty mb-0">Nema trenera za prikaz.</p>
            <AdminPagination :links="trainers.links" />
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

interface TrainerRow {
    id: number;
    name: string;
    role: string | null;
    photo: string | null;
    is_demo: boolean;
    status: string;
    translation: string;
    sort_order: number;
}

export default defineComponent({
    name: 'AdminTrainerIndex',
    components: { AdminLayout, AdminPagination, ConfirmAction, Link, StatusPill },
    props: {
        trainers: { type: Object as PropType<{ data: TrainerRow[]; links: PaginatorLink[] }>, required: true },
        filters: { type: Object as PropType<{ q: string }>, required: true },
    },
    data() {
        return { q: this.filters.q };
    },
    methods: {
        search(): void {
            router.get(this.$route('admin.trainers.index'), this.q ? { q: this.q } : {}, {
                preserveState: true,
                replace: true,
            });
        },
    },
});
</script>
