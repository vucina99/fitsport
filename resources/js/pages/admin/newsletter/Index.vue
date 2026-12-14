<template>
    <AdminLayout title="Newsletter">
        <p class="text-muted mb-4">
            Aktivnih pretplatnika: <strong class="tabular" data-testid="newsletter-active">{{ activeCount }}</strong>.
            Kada objavite vest (ili kada zakazana vest postane vidljiva), svaki aktivni pretplatnik dobija jedan mejl na
            svom jeziku. Demo vesti se ne šalju.
        </p>

        <form class="adm-toolbar adm-form" role="search" @submit.prevent="search">
            <div>
                <label class="form-label" for="q">Pretraga</label>
                <input id="q" v-model="form.q" type="search" class="form-control" placeholder="E-pošta" />
            </div>
            <div>
                <label class="form-label" for="status">Status</label>
                <select id="status" v-model="form.status" class="form-select">
                    <option value="">Sve</option>
                    <option value="active">Aktivni</option>
                    <option value="pending">Čekaju potvrdu</option>
                    <option value="unsubscribed">Odjavljeni</option>
                </select>
            </div>
            <button type="submit" class="adm-btn adm-btn--ghost">Primeni</button>
        </form>

        <div class="adm-card">
            <div v-if="subscribers.data.length" class="adm-table-wrap">
                <table class="adm-table">
                    <caption class="visually-hidden">
                        Prijave na newsletter, najnovije prve
                    </caption>
                    <thead>
                        <tr>
                            <th scope="col">Status</th>
                            <th scope="col">E-pošta</th>
                            <th scope="col">Jezik</th>
                            <th scope="col">Prijava</th>
                            <th scope="col">Potvrđeno</th>
                            <th v-if="canDelete" scope="col"><span class="visually-hidden">Akcije</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="subscriber in subscribers.data" :key="subscriber.id">
                            <td>
                                <span class="adm-pill" :class="statuses[subscriber.status]?.[1]">{{
                                    statuses[subscriber.status]?.[0] ?? subscriber.status
                                }}</span>
                            </td>
                            <td>{{ subscriber.email }}</td>
                            <td class="text-uppercase">{{ subscriber.locale }}</td>
                            <td class="tabular text-nowrap">{{ subscriber.subscribed_at }}</td>
                            <td class="tabular text-nowrap">{{ subscriber.confirmed_at || '-' }}</td>
                            <td v-if="canDelete" class="text-end">
                                <ConfirmAction
                                    label="Obriši"
                                    title="Trajno brisanje"
                                    :message="`Adresa ${subscriber.email} biće trajno obrisana sa liste.`"
                                    confirm-label="Obriši"
                                    :url="$route('admin.newsletter.destroy', subscriber.id)"
                                />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p v-else class="adm-empty mb-0">Nema prijava za prikaz.</p>
            <AdminPagination :links="subscribers.links" />
        </div>

        <p class="small text-muted mt-3 mb-0">
            Zaštita podataka: nepotvrđene prijave brišu se posle 7 dana, odjavljene adrese posle 30 dana. Listu ne
            izvozite i ne koristite ni za šta osim obaveštenja o novostima.
        </p>
    </AdminLayout>
</template>

<script lang="ts">
import { router } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AdminPagination, { type PaginatorLink } from '@/components/admin/AdminPagination.vue';
import ConfirmAction from '@/components/admin/ConfirmAction.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';

interface SubscriberRow {
    id: number;
    email: string;
    locale: string;
    status: 'active' | 'pending' | 'unsubscribed';
    subscribed_at: string | null;
    confirmed_at: string | null;
}

export default defineComponent({
    name: 'AdminNewsletterIndex',
    components: { AdminLayout, AdminPagination, ConfirmAction },
    props: {
        subscribers: { type: Object as PropType<{ data: SubscriberRow[]; links: PaginatorLink[] }>, required: true },
        filters: { type: Object as PropType<{ q: string; status: string }>, required: true },
        activeCount: { type: Number, required: true },
        canDelete: { type: Boolean, default: false },
    },
    data() {
        return {
            form: { ...this.filters },
            statuses: {
                active: ['Aktivan', 'adm-pill--ok'],
                pending: ['Čeka potvrdu', 'adm-pill--warn'],
                unsubscribed: ['Odjavljen', ''],
            } as Record<string, [string, string]>,
        };
    },
    methods: {
        search(): void {
            const query = Object.fromEntries(Object.entries(this.form).filter(([, value]) => value !== ''));
            router.get(this.$route('admin.newsletter.index'), query, { preserveState: true, replace: true });
        },
    },
});
</script>
