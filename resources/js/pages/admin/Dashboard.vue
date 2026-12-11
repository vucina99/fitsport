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
            <a v-if="permissions.manageContent" :href="safeRoute('admin.news.index')" class="adm-stat">
                <strong>{{ stats.draftNews ?? 0 }}</strong><span>Novosti u nacrtu</span>
            </a>
        </div>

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
                                <span class="adm-pill" :class="complaint.status === 'new' ? 'adm-pill--alert' : ''">{{
                                    statusLabel(complaint.status)
                                }}</span>
                            </td>
                            <td class="text-nowrap">{{ complaint.created }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p v-else class="adm-empty mb-0">Nema primljenih žalbi.</p>
        </section>

        <p class="small text-muted mt-4 mb-0">
            Lokacije, cenovnik, raspored, galerija, česta pitanja i tekstovi stranica menjaju se kroz kod sajta.
        </p>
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
    draftNews?: number;
}

const STATUS: Record<string, string> = { new: 'Nova', in_review: 'U obradi', resolved: 'Rešena', closed: 'Zatvorena' };

export default defineComponent({
    name: 'AdminDashboard',
    components: { AdminLayout },
    props: {
        stats: { type: Object as PropType<Stats>, required: true },
        recentComplaints: {
            type: Array as PropType<
                { id: number; reference: string; type: string; subject: string; status: string; created: string }[]
            >,
            default: () => [],
        },
    },
    computed: {
        permissions(): AdminPermissions {
            return this.$page.props.auth?.permissions ?? { manageContent: false, manageUsers: false, useInbox: false };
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
