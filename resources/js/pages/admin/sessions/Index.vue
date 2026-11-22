<template>
    <AdminLayout title="Raspored">
        <template #actions>
            <Link :href="createUrl" class="adm-btn adm-btn--primary">Novi termin</Link>
        </template>

        <div class="adm-card mb-3">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                <Link :href="weekUrl(week.prev)" class="adm-btn adm-btn--ghost adm-btn--sm" preserve-scroll
                    >‹ Prethodna</Link
                >
                <Link
                    v-if="!week.isCurrent"
                    :href="weekUrl(week.current)"
                    class="adm-btn adm-btn--ghost adm-btn--sm"
                    preserve-scroll
                    >Ova nedelja</Link
                >
                <Link :href="weekUrl(week.next)" class="adm-btn adm-btn--ghost adm-btn--sm" preserve-scroll
                    >Sledeća ›</Link
                >
                <h2 class="mb-0 ms-md-2" aria-live="polite">Nedelja {{ week.label }}</h2>
                <span class="small text-muted ms-auto">Vreme je prikazano po lokalnom vremenu ({{ timezone }}).</span>
            </div>

            <form class="adm-toolbar adm-form mb-0" aria-label="Filteri rasporeda" @submit.prevent="apply">
                <div>
                    <label class="form-label" for="f-location">Lokacija</label>
                    <select id="f-location" v-model="form.location" class="form-select">
                        <option :value="null">Sve lokacije</option>
                        <option v-for="item in locations" :key="item.id" :value="item.id">
                            {{ item.name }}{{ item.is_demo ? ' (DEMO)' : '' }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="f-type">Program</label>
                    <select id="f-type" v-model="form.type" class="form-select">
                        <option :value="null">Svi programi</option>
                        <option v-for="item in types" :key="item.id" :value="item.id">{{ item.name }}</option>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="f-trainer">Trener</label>
                    <select id="f-trainer" v-model="form.trainer" class="form-select">
                        <option :value="null">Svi treneri</option>
                        <option v-for="item in trainers" :key="item.id" :value="item.id">{{ item.name }}</option>
                    </select>
                </div>
                <button type="submit" class="adm-btn adm-btn--ghost">Primeni</button>
            </form>

            <div class="d-flex flex-wrap gap-2 mt-3" role="group" aria-label="Brzi filter">
                <button
                    v-for="option in views"
                    :key="option.value"
                    type="button"
                    class="adm-btn adm-btn--sm"
                    :class="filters.view === option.value ? 'adm-btn--primary' : 'adm-btn--ghost'"
                    :aria-pressed="filters.view === option.value ? 'true' : 'false'"
                    @click="setView(option.value)"
                >
                    {{ option.label }}
                </button>
                <span class="small text-muted align-self-center ms-md-2">
                    Ukupno {{ counts.total }}, otkazano {{ counts.cancelled }}, DEMO {{ counts.demo }}
                </span>
            </div>
        </div>

        <WeekGrid
            :days="days"
            :sessions="sessions"
            :location-id="filters.location"
            :label="`Raspored za nedelju ${week.label}`"
        />
    </AdminLayout>
</template>

<script lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import WeekGrid, { type WeekDay, type WeekSession } from '@/components/admin/WeekGrid.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';

interface WeekInfo {
    iso: string;
    label: string;
    prev: string;
    next: string;
    current: string;
    isCurrent: boolean;
}

interface Filters {
    location: number | null;
    type: number | null;
    trainer: number | null;
    view: string;
}

export default defineComponent({
    name: 'AdminSessionIndex',
    components: { AdminLayout, Link, WeekGrid },
    props: {
        week: { type: Object as PropType<WeekInfo>, required: true },
        days: { type: Array as PropType<WeekDay[]>, required: true },
        sessions: { type: Array as PropType<WeekSession[]>, required: true },
        counts: { type: Object as PropType<{ total: number; cancelled: number; demo: number }>, required: true },
        filters: { type: Object as PropType<Filters>, required: true },
        timezone: { type: String, default: 'Europe/Belgrade' },
        locations: { type: Array as PropType<{ id: number; name: string; is_demo: boolean }[]>, required: true },
        types: { type: Array as PropType<{ id: number; name: string }[]>, required: true },
        trainers: { type: Array as PropType<{ id: number; name: string }[]>, required: true },
    },
    data() {
        return {
            form: { location: this.filters.location, type: this.filters.type, trainer: this.filters.trainer },
            views: [
                { value: 'all', label: 'Svi' },
                { value: 'scheduled', label: 'Zakazani' },
                { value: 'cancelled', label: 'Otkazani' },
                { value: 'demo', label: 'DEMO' },
            ],
        };
    },
    computed: {
        createUrl(): string {
            return this.$route(
                'admin.sessions.create',
                this.filters.location ? { location: this.filters.location } : {},
            );
        },
    },
    methods: {
        query(overrides: Record<string, string | number | null> = {}): Record<string, string | number> {
            const all: Record<string, string | number | null> = {
                week: this.week.iso,
                location: this.filters.location,
                type: this.filters.type,
                trainer: this.filters.trainer,
                view: this.filters.view === 'all' ? null : this.filters.view,
                ...overrides,
            };
            const clean: Record<string, string | number> = {};
            for (const [key, value] of Object.entries(all)) {
                if (value !== null && value !== '') clean[key] = value;
            }
            return clean;
        },
        weekUrl(iso: string): string {
            return this.$route('admin.sessions.index', this.query({ week: iso }));
        },
        apply(): void {
            router.get(
                this.$route('admin.sessions.index'),
                this.query({ location: this.form.location, type: this.form.type, trainer: this.form.trainer }),
                { preserveState: true, preserveScroll: true, replace: true },
            );
        },
        setView(view: string): void {
            router.get(this.$route('admin.sessions.index'), this.query({ view: view === 'all' ? null : view }), {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            });
        },
    },
});
</script>
