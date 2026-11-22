<template>
    <AdminLayout title="Kontrolna tabla">
        <div class="adm-stats mb-4">
            <template v-if="permissions.useInbox">
                <a
                    :href="safeRoute('admin.messages.index')"
                    class="adm-stat"
                    :class="{ 'is-alert': (stats.newMessages ?? 0) > 0 }"
                >
                    <strong>{{ stats.newMessages ?? 0 }}</strong><span>Nove poruke</span>
                </a>
                <a
                    :href="safeRoute('admin.complaints.index')"
                    class="adm-stat"
                    :class="{ 'is-alert': (stats.newComplaints ?? 0) > 0 }"
                >
                    <strong>{{ stats.newComplaints ?? 0 }}</strong><span>Nove žalbe i sugestije</span>
                </a>
                <div class="adm-stat">
                    <strong>{{ stats.openComplaints ?? 0 }}</strong><span>Otvorene žalbe</span>
                </div>
            </template>
            <template v-if="permissions.manageContent">
                <div class="adm-stat">
                    <strong>{{ stats.sessionsThisWeek ?? 0 }}</strong><span>Treninga u narednih 7 dana</span>
                </div>
                <div class="adm-stat">
                    <strong>{{ stats.draftNews ?? 0 }}</strong><span>Novosti u nacrtu</span>
                </div>
                <div class="adm-stat" :class="{ 'is-alert': (stats.unconfirmedPrices ?? 0) > 0 }">
                    <strong>{{ stats.unconfirmedPrices ?? 0 }}</strong><span>Cene čekaju potvrdu</span>
                </div>
            </template>
        </div>

        <div class="row g-3">
            <div :class="permissions.manageContent ? 'col-xl-7' : 'col-12'">
                <section v-if="permissions.manageContent" class="adm-card">
                    <h2>Lokacije i objava</h2>
                    <div class="adm-table-wrap">
                        <table class="adm-table">
                            <thead>
                                <tr>
                                    <th>Lokacija</th>
                                    <th>Status</th>
                                    <th>Provera</th>
                                    <th>Indeksiranje</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="location in locations" :key="location.id">
                                    <td>
                                        {{ location.name }}
                                        <span v-if="location.demo" class="adm-pill adm-pill--demo ms-1">DEMO</span>
                                    </td>
                                    <td>
                                        <span
                                            class="adm-pill"
                                            :class="location.status === 'published' ? 'adm-pill--ok' : 'adm-pill--warn'"
                                        >
                                            {{ location.status === 'published' ? 'Objavljeno' : 'Nacrt' }}
                                        </span>
                                    </td>
                                    <td>
                                        <span
                                            class="adm-pill"
                                            :class="location.verified ? 'adm-pill--ok' : 'adm-pill--alert'"
                                        >
                                            {{ location.verified ? 'Potvrđeno' : 'Nije potvrđeno' }}
                                        </span>
                                    </td>
                                    <td>{{ location.indexable ? 'Da' : 'Ne (noindex)' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section v-if="permissions.useInbox" class="adm-card">
                    <h2>Najnovije žalbe i sugestije</h2>
                    <div v-if="recentComplaints.length" class="adm-table-wrap">
                        <table class="adm-table">
                            <thead>
                                <tr>
                                    <th>Broj</th>
                                    <th>Tema</th>
                                    <th>Status</th>
                                    <th>Primljeno</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="complaint in recentComplaints" :key="complaint.id">
                                    <td class="text-nowrap">{{ complaint.reference }}</td>
                                    <td>{{ complaint.subject }}</td>
                                    <td>
                                        <span
                                            class="adm-pill"
                                            :class="complaint.status === 'new' ? 'adm-pill--alert' : ''"
                                            >{{ statusLabel(complaint.status) }}</span
                                        >
                                    </td>
                                    <td class="text-nowrap">{{ complaint.created }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p v-else class="adm-empty mb-0">Nema primljenih žalbi.</p>
                </section>
            </div>

            <div v-if="permissions.manageContent" class="col-xl-5">
                <section class="adm-card">
                    <h2>Prevodi koji čekaju proveru</h2>
                    <p class="small text-muted">
                        Srpski tekst je izvor. Engleska verzija se ne objavljuje kao proverena dok je urednik ne odobri.
                    </p>
                    <ul class="list-unstyled mb-0">
                        <li
                            v-for="row in pendingTranslations"
                            :key="row.label"
                            class="d-flex justify-content-between py-1 border-bottom"
                        >
                            <span>{{ row.label }}</span>
                            <span class="adm-pill" :class="row.count ? 'adm-pill--warn' : 'adm-pill--ok'">{{
                                row.count
                            }}</span>
                        </li>
                    </ul>
                </section>

                <section class="adm-card">
                    <h2>Naredni treninzi</h2>
                    <ul v-if="upcoming.length" class="list-unstyled mb-0">
                        <li
                            v-for="session in upcoming"
                            :key="session.id"
                            class="d-flex justify-content-between gap-2 py-1 border-bottom"
                        >
                            <span>
                                <strong class="tabular">{{ session.when }}</strong> {{ session.type }}
                                <span v-if="session.demo" class="adm-pill adm-pill--demo ms-1">DEMO</span>
                                <span v-if="session.cancelled" class="adm-pill adm-pill--alert ms-1">Otkazano</span>
                            </span>
                            <span class="text-muted small">{{ session.location }}</span>
                        </li>
                    </ul>
                    <p v-else class="adm-empty mb-0">Nema zakazanih treninga.</p>
                </section>
            </div>
        </div>
    </AdminLayout>
</template>

<script lang="ts">
import { defineComponent, type PropType } from 'vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import type { AdminPermissions } from '@/types/models';

/** The server only sends the numbers the signed-in role may use. */
interface Stats {
    newMessages?: number;
    newComplaints?: number;
    openComplaints?: number;
    sessionsThisWeek?: number;
    draftNews?: number;
    unconfirmedPrices?: number;
}

const STATUS: Record<string, string> = { new: 'Nova', in_review: 'U obradi', resolved: 'Rešena', closed: 'Zatvorena' };

export default defineComponent({
    name: 'AdminDashboard',
    components: { AdminLayout },
    props: {
        stats: { type: Object as PropType<Stats>, required: true },
        locations: {
            type: Array as PropType<
                {
                    id: number;
                    name: string;
                    slug: string;
                    status: string;
                    demo: boolean;
                    verified: boolean;
                    indexable: boolean;
                }[]
            >,
            default: () => [],
        },
        pendingTranslations: { type: Array as PropType<{ label: string; count: number }[]>, default: () => [] },
        recentComplaints: {
            type: Array as PropType<
                { id: number; reference: string; type: string; subject: string; status: string; created: string }[]
            >,
            default: () => [],
        },
        upcoming: {
            type: Array as PropType<
                { id: number; when: string; type: string; location: string; cancelled: boolean; demo: boolean }[]
            >,
            default: () => [],
        },
    },
    computed: {
        permissions(): AdminPermissions {
            return (
                this.$page.props.auth?.permissions ?? {
                    manageContent: false,
                    manageUsers: false,
                    useInbox: false,
                    manageSettings: false,
                }
            );
        },
    },
    methods: {
        statusLabel(status: string): string {
            return STATUS[status] ?? status;
        },
        safeRoute(name: string): string {
            try {
                return this.$route(name);
            } catch {
                return '#';
            }
        },
    },
});
</script>
