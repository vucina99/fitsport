<template>
    <AdminLayout title="Cenovnik">
        <template #actions>
            <Link :href="$route('admin.price-categories.index')" class="adm-btn adm-btn--ghost">Kategorije</Link>
            <Link :href="createUrl" class="adm-btn adm-btn--primary">Nova cena</Link>
        </template>

        <form class="adm-toolbar adm-form" role="search" aria-label="Filter cena" @submit.prevent="applyFilters">
            <div>
                <label class="form-label" for="f-location">Lokacija</label>
                <select id="f-location" v-model="location" class="form-select">
                    <option :value="null">Sve lokacije</option>
                    <option v-for="item in locations" :key="item.id" :value="item.id">
                        {{ item.name }}{{ item.is_demo ? ' (DEMO)' : '' }}
                    </option>
                </select>
            </div>
            <div>
                <label class="form-label" for="f-category">Kategorija</label>
                <select id="f-category" v-model="category" class="form-select">
                    <option :value="null">Sve kategorije</option>
                    <option v-for="item in categories" :key="item.id" :value="item.id">{{ item.name }}</option>
                </select>
            </div>
            <button type="submit" class="adm-btn adm-btn--ghost">Primeni</button>
        </form>

        <p v-if="!groups.length" class="adm-card adm-empty mb-0">Nema cena za izabrane filtere.</p>

        <section v-for="group in groups" :key="group.key" class="adm-card" :aria-labelledby="`grp-${group.key}`">
            <h2 :id="`grp-${group.key}`">
                {{ group.location }} / {{ group.category }}
                <span v-if="group.location_demo" class="adm-pill adm-pill--demo ms-1">DEMO lokacija</span>
            </h2>
            <div class="adm-table-wrap">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th scope="col">Naziv</th>
                            <th scope="col" class="text-end">Cena</th>
                            <th scope="col">Jedinica</th>
                            <th scope="col">Važi</th>
                            <th scope="col">Oznake</th>
                            <th scope="col">Status</th>
                            <th scope="col">Prevod</th>
                            <th scope="col">Redosled</th>
                            <th scope="col"><span class="visually-hidden">Akcije</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(plan, index) in group.plans" :key="plan.id">
                            <td>
                                <Link :href="$route('admin.prices.edit', plan.id)">{{ plan.name }}</Link>
                            </td>
                            <td class="text-end tabular text-nowrap">{{ plan.price_formatted }}</td>
                            <td>{{ plan.unit }}</td>
                            <td class="text-nowrap">
                                <span :class="{ 'text-danger': plan.expired }">{{ validity(plan) }}</span>
                                <span v-if="plan.expired" class="visually-hidden">(isteklo)</span>
                            </td>
                            <td>
                                <span class="d-inline-flex flex-wrap gap-1">
                                    <span v-if="plan.is_featured" class="adm-pill adm-pill--ok">Istaknuto</span>
                                    <span v-if="plan.is_demo" class="adm-pill adm-pill--demo">DEMO</span>
                                    <span v-if="plan.needs_confirmation" class="adm-pill adm-pill--warn"
                                        >Čeka potvrdu</span
                                    >
                                    <span v-if="plan.expired" class="adm-pill adm-pill--alert">Isteklo</span>
                                </span>
                            </td>
                            <td><StatusPill :status="plan.status" /></td>
                            <td><StatusPill :status="plan.translation" kind="translation" /></td>
                            <td class="text-nowrap">
                                <button
                                    type="button"
                                    class="adm-btn adm-btn--ghost adm-btn--sm"
                                    :disabled="index === 0 || reordering"
                                    :aria-label="`Pomeri gore: ${plan.name}`"
                                    @click="move(group, index, -1)"
                                >
                                    ↑
                                </button>
                                <button
                                    type="button"
                                    class="adm-btn adm-btn--ghost adm-btn--sm ms-1"
                                    :disabled="index === group.plans.length - 1 || reordering"
                                    :aria-label="`Pomeri dole: ${plan.name}`"
                                    @click="move(group, index, 1)"
                                >
                                    ↓
                                </button>
                            </td>
                            <td class="text-end">
                                <ConfirmAction
                                    label="Obriši"
                                    title="Brisanje cene"
                                    :message="`Obrisati cenu: ${plan.name}?`"
                                    confirm-label="Obriši"
                                    :url="$route('admin.prices.destroy', plan.id)"
                                />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </AdminLayout>
</template>

<script lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import ConfirmAction from '@/components/admin/ConfirmAction.vue';
import StatusPill from '@/components/admin/StatusPill.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';

interface PlanRow {
    id: number;
    name: string;
    price: number;
    price_formatted: string;
    unit: string;
    valid_from: string | null;
    valid_until: string | null;
    expired: boolean;
    is_featured: boolean;
    is_demo: boolean;
    needs_confirmation: boolean;
    status: string;
    translation: string;
}

interface PlanGroup {
    key: string;
    location: string;
    location_demo: boolean;
    category: string;
    plans: PlanRow[];
}

interface Option {
    id: number;
    name: string;
    is_demo?: boolean;
}

export default defineComponent({
    name: 'AdminPriceIndex',
    components: { AdminLayout, ConfirmAction, Link, StatusPill },
    props: {
        groups: { type: Array as PropType<PlanGroup[]>, required: true },
        filters: { type: Object as PropType<{ location: number | null; category: number | null }>, required: true },
        locations: { type: Array as PropType<Option[]>, required: true },
        categories: { type: Array as PropType<Option[]>, required: true },
    },
    data() {
        return {
            location: this.filters.location,
            category: this.filters.category,
            reordering: false,
        };
    },
    computed: {
        createUrl(): string {
            const params: Record<string, number> = {};
            if (this.filters.location) params.location = this.filters.location;
            if (this.filters.category) params.category = this.filters.category;
            return this.$route('admin.prices.create', params);
        },
    },
    methods: {
        applyFilters(): void {
            const query: Record<string, number> = {};
            if (this.location) query.location = this.location;
            if (this.category) query.category = this.category;
            router.get(this.$route('admin.prices.index'), query, { preserveState: true, replace: true });
        },
        validity(plan: PlanRow): string {
            if (!plan.valid_from && !plan.valid_until) return 'bez ograničenja';
            if (plan.valid_from && plan.valid_until) return `${plan.valid_from} do ${plan.valid_until}`;
            return plan.valid_from ? `od ${plan.valid_from}` : `do ${plan.valid_until}`;
        },
        move(group: PlanGroup, index: number, delta: number): void {
            const ids = group.plans.map((p) => p.id);
            const target = index + delta;
            if (target < 0 || target >= ids.length) return;
            const moved = ids.splice(index, 1);
            ids.splice(target, 0, ...moved);
            router.post(
                this.$route('admin.prices.reorder'),
                { ids },
                {
                    preserveScroll: true,
                    onStart: () => (this.reordering = true),
                    onFinish: () => (this.reordering = false),
                },
            );
        },
    },
});
</script>
