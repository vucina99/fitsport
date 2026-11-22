<template>
    <AdminLayout title="Lokacije">
        <template #actions>
            <Link :href="$route('admin.locations.create')" class="adm-btn adm-btn--primary">Nova lokacija</Link>
        </template>

        <p class="small text-muted">
            Demo lokacije su primeri sa privremenim podacima. Ne pojavljuju se u mapi sajta, strukturiranim podacima ni
            u javnoj navigaciji dok ih vlasnik ne potvrdi.
        </p>

        <div class="adm-card">
            <div v-if="locations.length" class="adm-table-wrap">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th scope="col">Naziv</th>
                            <th scope="col">Status</th>
                            <th scope="col">Prevod</th>
                            <th scope="col">Verifikacija</th>
                            <th scope="col">Indeksiranje</th>
                            <th scope="col"><span class="visually-hidden">Akcije</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="location in locations" :key="location.id">
                            <td>
                                <Link :href="$route('admin.locations.edit', location.slug)">{{ location.name }}</Link>
                                <span v-if="location.is_demo" class="adm-pill adm-pill--demo ms-2">DEMO</span>
                                <div class="small text-muted">/lokacije/{{ location.slug }}</div>
                            </td>
                            <td><StatusPill :status="location.status" /></td>
                            <td><StatusPill :status="location.translation" kind="translation" /></td>
                            <td>
                                <span
                                    class="adm-pill"
                                    :class="location.is_verified ? 'adm-pill--ok' : 'adm-pill--warn'"
                                >
                                    {{ location.is_verified ? 'Verifikovano' : 'Nije potvrđeno' }}
                                </span>
                            </td>
                            <td>{{ location.is_indexable ? 'Da' : 'Ne (noindex)' }}</td>
                            <td class="text-end text-nowrap">
                                <a
                                    v-if="location.preview_url"
                                    :href="location.preview_url"
                                    target="_blank"
                                    rel="noopener"
                                    class="adm-btn adm-btn--ghost adm-btn--sm"
                                >
                                    Pregled<span class="visually-hidden"> (otvara se u novom prozoru)</span>
                                </a>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p v-else class="adm-empty mb-0">Nema lokacija.</p>
        </div>
    </AdminLayout>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import StatusPill from '@/components/admin/StatusPill.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';

interface LocationRow {
    id: number;
    slug: string;
    name: string;
    city: string | null;
    status: string;
    translation: string;
    is_demo: boolean;
    is_verified: boolean;
    is_indexable: boolean;
    preview_url: string | null;
}

export default defineComponent({
    name: 'AdminLocationIndex',
    components: { AdminLayout, Link, StatusPill },
    props: {
        locations: { type: Array as PropType<LocationRow[]>, required: true },
    },
});
</script>
