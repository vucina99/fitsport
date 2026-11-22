<template>
    <div class="wk" role="region" :aria-label="label">
        <section
            v-for="day in days"
            :key="day.date"
            class="wk-day"
            :class="{ 'is-today': day.today }"
            :aria-labelledby="`wk-${day.date}`"
        >
            <header class="wk-day__head">
                <h3 :id="`wk-${day.date}`">
                    {{ day.label }}
                    <span class="wk-day__date">{{ day.dayMonth }}</span>
                    <span v-if="day.today" class="visually-hidden">(danas)</span>
                </h3>
                <Link
                    :href="createUrl(day.date)"
                    class="wk-day__add"
                    :aria-label="`Dodaj termin, ${day.label} ${day.dayMonth}`"
                    >+ Termin</Link
                >
            </header>
            <ul v-if="byDay[day.date]?.length" class="wk-list">
                <li v-for="session in byDay[day.date]" :key="session.id">
                    <Link
                        :href="$route('admin.sessions.edit', session.id)"
                        class="wk-item"
                        :class="{ 'is-cancelled': session.cancelled, 'is-demo': session.demo, 'is-past': session.past }"
                    >
                        <span class="wk-item__time tabular">{{ session.start }} do {{ session.end }}</span>
                        <span class="wk-item__type">{{ session.type }}</span>
                        <span class="wk-item__meta"
                            >{{ session.location
                            }}<template v-if="session.trainer">, {{ session.trainer }}</template></span
                        >
                        <span v-if="hasFlags(session)" class="wk-item__flags">
                            <span v-if="session.cancelled" class="adm-pill adm-pill--alert">Otkazano</span>
                            <span v-if="session.demo" class="adm-pill adm-pill--demo">DEMO</span>
                            <span v-if="session.full" class="adm-pill adm-pill--warn">Popunjeno</span>
                            <span v-if="!session.type_published" class="adm-pill">Program u nacrtu</span>
                            <span v-if="session.series" class="adm-pill">Serija</span>
                        </span>
                        <span v-if="session.cancelled && session.reason" class="wk-item__reason"
                            >Razlog: {{ session.reason }}</span
                        >
                    </Link>
                </li>
            </ul>
            <p v-else class="wk-empty">Nema termina</p>
        </section>
    </div>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';

export interface WeekDay {
    date: string;
    label: string;
    dayMonth: string;
    today: boolean;
}

export interface WeekSession {
    id: number;
    date: string;
    start: string;
    end: string;
    type: string | null;
    type_published: boolean;
    trainer: string | null;
    location: string | null;
    location_id: number;
    capacity: number | null;
    status: string;
    cancelled: boolean;
    reason: string | null;
    full: boolean;
    demo: boolean;
    series: boolean;
    past: boolean;
}

/**
 * Seven-day admin calendar: columns on wide screens, a stacked list on
 * phones. Each class links to its edit screen; states are shown as text
 * labels, never by color alone.
 */
export default defineComponent({
    name: 'WeekGrid',
    components: { Link },
    props: {
        days: { type: Array as PropType<WeekDay[]>, required: true },
        sessions: { type: Array as PropType<WeekSession[]>, required: true },
        locationId: { type: Number as PropType<number | null>, default: null },
        label: { type: String, default: 'Nedeljni raspored' },
    },
    computed: {
        byDay(): Record<string, WeekSession[]> {
            const map: Record<string, WeekSession[]> = {};
            for (const session of this.sessions) {
                (map[session.date] ??= []).push(session);
            }
            return map;
        },
    },
    methods: {
        createUrl(date: string): string {
            const params: Record<string, string | number> = { date };
            if (this.locationId) params.location = this.locationId;
            return this.$route('admin.sessions.create', params);
        },
        hasFlags(session: WeekSession): boolean {
            return session.cancelled || session.demo || session.full || !session.type_published || session.series;
        },
    },
});
</script>

<style scoped>
.wk {
    display: grid;
    gap: 0.75rem;
}

@media (min-width: 1200px) {
    .wk {
        grid-template-columns: repeat(7, minmax(0, 1fr));
        gap: 0.5rem;
    }
}

.wk-day {
    background: var(--color-white);
    border: 1px solid var(--line);
    border-radius: var(--radius);
    padding: 0.75rem;
    min-width: 0;
}

.wk-day.is-today {
    border-color: var(--color-primary);
    box-shadow: inset 0 3px 0 var(--color-primary);
}

.wk-day__head {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.35rem 0.5rem;
    margin-bottom: 0.5rem;
}

.wk-day__head h3 {
    margin: 0;
    font-size: 0.9rem;
    font-weight: 800;
    letter-spacing: 0;
}

.wk-day__date {
    font-weight: 600;
    color: var(--ink-soft);
    margin-left: 0.25rem;
}

/* Seven narrow columns: stack name, date and add button the same way in every day so rows align. */
@media (min-width: 1200px) {
    .wk-day__head {
        flex-direction: column;
        align-items: flex-start;
    }

    .wk-day__date {
        display: block;
        margin-left: 0;
    }
}

.wk-day__add {
    display: inline-flex;
    align-items: center;
    min-height: 30px;
    padding: 0 0.55rem;
    border: 1px solid var(--line-strong);
    border-radius: var(--radius-sm);
    color: var(--ink);
    font-size: 0.78rem;
    font-weight: 700;
    white-space: nowrap;
    text-decoration: none;
}

.wk-day__add:hover {
    border-color: var(--color-primary);
    background: var(--color-primary);
    color: var(--ink-deep);
}

.wk-list {
    list-style: none;
    margin: 0;
    padding: 0;
    display: grid;
    gap: 0.4rem;
}

.wk-item {
    display: grid;
    gap: 0.15rem;
    padding: 0.5rem 0.6rem;
    border: 1px solid var(--line);
    border-left: 4px solid var(--color-primary);
    border-radius: var(--radius-sm);
    color: var(--ink);
    text-decoration: none;
    font-size: 0.82rem;
    background: var(--color-white);
}

.wk-item:hover,
.wk-item:focus-visible {
    border-color: var(--ink);
}

.wk-item:focus-visible {
    outline: 3px solid var(--ink);
    outline-offset: 2px;
}

.wk-item.is-demo {
    border-left-color: var(--demo);
    background: repeating-linear-gradient(135deg, transparent 0 8px, rgba(0, 0, 0, 0.03) 8px 16px);
}

.wk-item.is-cancelled {
    border-left-color: #7d1f18;
}

.wk-item.is-cancelled .wk-item__type {
    text-decoration: line-through;
}

.wk-item.is-past {
    /* muted without opacity, so meta text keeps AA contrast */
    background-color: #f6f7f8;
}

.wk-item.is-past:not(.is-demo):not(.is-cancelled) {
    border-left-color: var(--line-strong);
}

.wk-item.is-past .wk-item__time {
    color: var(--ink-soft);
}

.wk-item__time {
    font-weight: 800;
}

.wk-item__type {
    font-weight: 700;
}

.wk-item__meta,
.wk-item__reason {
    color: var(--ink-soft);
}

.wk-item__flags {
    display: flex;
    flex-wrap: wrap;
    gap: 0.25rem;
    margin-top: 0.15rem;
}

.wk-empty {
    margin: 0;
    font-size: 0.8rem;
    color: var(--ink-soft);
}
</style>
