<template>
    <AdminLayout title="Korisnici">
        <template #actions>
            <Link :href="$route('admin.users.create')" class="adm-btn adm-btn--primary">Novi korisnik</Link>
        </template>

        <div v-if="errorList.length" class="alert alert-danger adm-flash" role="alert">
            <p v-for="message in errorList" :key="message" class="mb-0">{{ message }}</p>
        </div>

        <form class="adm-toolbar adm-form" role="search" @submit.prevent="search">
            <div>
                <label class="form-label" for="q">Pretraga</label>
                <input id="q" v-model="q" type="search" class="form-control" placeholder="Ime ili mejl adresa" />
            </div>
            <button type="submit" class="adm-btn adm-btn--ghost">Traži</button>
        </form>

        <div class="adm-card">
            <p class="small text-muted">
                Uloga određuje šta korisnik vidi u CMS-u. Nalog koji je već korišćen za prijavu se ne briše nego
                deaktivira, da dnevnik aktivnosti zadrži autora izmena.
            </p>
            <div v-if="users.data.length" class="adm-table-wrap">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th scope="col">Ime</th>
                            <th scope="col">Mejl adresa</th>
                            <th scope="col">Uloga</th>
                            <th scope="col">Status</th>
                            <th scope="col">Poslednja prijava</th>
                            <th scope="col"><span class="visually-hidden">Akcije</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="user in users.data" :key="user.id">
                            <td>
                                <Link :href="$route('admin.users.edit', user.id)">{{ user.name }}</Link>
                                <span v-if="user.is_self" class="adm-pill ms-1">Vi</span>
                            </td>
                            <td class="text-break">{{ user.email }}</td>
                            <td>
                                <span class="adm-pill" :class="{ 'adm-pill--alert': !user.role }">{{
                                    user.role_label
                                }}</span>
                            </td>
                            <td>
                                <span class="adm-pill" :class="user.is_active ? 'adm-pill--ok' : 'adm-pill--warn'">{{
                                    user.is_active ? 'Aktivan' : 'Neaktivan'
                                }}</span>
                            </td>
                            <td class="text-nowrap tabular">{{ user.last_login || 'Nikada' }}</td>
                            <td class="text-end">
                                <div class="d-inline-flex flex-wrap gap-1 justify-content-end">
                                    <ConfirmAction
                                        v-if="user.can.deactivate"
                                        label="Deaktiviraj"
                                        title="Deaktivacija naloga"
                                        :message="`Deaktivirati nalog ${user.name}? Korisnik se odmah odjavljuje i ne može se ponovo prijaviti dok nalog ne aktivirate.`"
                                        confirm-label="Deaktiviraj"
                                        method="post"
                                        :url="$route('admin.users.deactivate', user.id)"
                                    />
                                    <ConfirmAction
                                        v-if="user.can.activate"
                                        label="Aktiviraj"
                                        title="Aktivacija naloga"
                                        :message="`Ponovo aktivirati nalog ${user.name}?`"
                                        confirm-label="Aktiviraj"
                                        method="post"
                                        :danger="false"
                                        button-class="adm-btn adm-btn--ghost adm-btn--sm"
                                        :url="$route('admin.users.activate', user.id)"
                                    />
                                    <ConfirmAction
                                        v-if="user.can.delete"
                                        label="Obriši"
                                        title="Brisanje naloga"
                                        :message="`Trajno obrisati nalog ${user.name}? Nalog nikada nije korišćen za prijavu.`"
                                        confirm-label="Obriši"
                                        :url="$route('admin.users.destroy', user.id)"
                                    />
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p v-else class="adm-empty mb-0">Nema korisnika za prikaz.</p>
            <AdminPagination :links="users.links" />
        </div>
    </AdminLayout>
</template>

<script lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AdminPagination, { type PaginatorLink } from '@/components/admin/AdminPagination.vue';
import ConfirmAction from '@/components/admin/ConfirmAction.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';

interface UserRow {
    id: number;
    name: string;
    email: string;
    role: string | null;
    role_label: string;
    is_active: boolean;
    last_login: string | null;
    is_self: boolean;
    can: { deactivate: boolean; activate: boolean; delete: boolean };
}

export default defineComponent({
    name: 'AdminUserIndex',
    components: { AdminLayout, AdminPagination, ConfirmAction, Link },
    props: {
        users: { type: Object as PropType<{ data: UserRow[]; links: PaginatorLink[] }>, required: true },
        filters: { type: Object as PropType<{ q: string }>, required: true },
    },
    data() {
        return { q: this.filters.q };
    },
    computed: {
        errorList(): string[] {
            return Object.values((this.$page.props.errors ?? {}) as Record<string, string>);
        },
    },
    methods: {
        search(): void {
            router.get(this.$route('admin.users.index'), this.q ? { q: this.q } : {}, {
                preserveState: true,
                replace: true,
            });
        },
    },
});
</script>
