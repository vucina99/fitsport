<template>
    <div class="fs-week">
        <section
            v-for="day in days"
            :key="day.date"
            class="fs-day"
            :class="{ 'is-today': day.today }"
            :aria-label="`${day.label} ${day.dayMonth}`"
        >
            <h3 class="fs-day__head h6 mb-0">
                {{ day.label }}
                <span
                    >{{ day.dayMonth }}<template v-if="day.today"> · {{ $t('today') }}</template></span
                >
            </h3>
            <ul v-if="byDay[day.date]?.length" class="fs-day__list">
                <li
                    v-for="session in byDay[day.date]"
                    :key="session.id"
                    class="fs-session"
                    :class="{ 'is-cancelled': session.cancelled, 'is-full': session.full && !session.cancelled }"
                >
                    <time class="fs-session__time" :datetime="session.iso">{{ session.start }}-{{ session.end }}</time>
                    <span class="fs-session__name">
                        {{ session.type }}
                        <span v-if="session.demo && !hideDemoBadges" class="fs-demo-badge ms-1">{{ $t('demo') }}</span>
                    </span>
                    <span class="fs-session__meta">
                        <template v-if="showLocation && session.location">{{ session.location }}</template>
                        <template v-if="showLocation && session.location && session.trainer"> · </template>
                        <template v-if="session.trainer">{{ session.trainer }}</template>
                    </span>
                    <span v-if="session.note && !session.cancelled" class="fs-session__meta fs-session__note">{{
                        session.note
                    }}</span>
                    <span v-if="session.cancelled" class="fs-session__status">
                        {{ $t('schedule.cancelled')
                        }}<template v-if="session.cancellationReason">: {{ session.cancellationReason }}</template>
                    </span>
                    <span v-else-if="session.full" class="fs-session__status text-body">{{ $t('schedule.full') }}</span>
                </li>
            </ul>
            <p v-else class="fs-day__empty">{{ $t('schedule.no_sessions') }}</p>
        </section>
    </div>
</template>

<script lang="ts">
import { defineComponent, type PropType } from 'vue';
import type { SessionItem } from '@/types/content';

export interface DayColumn {
    date: string;
    weekday: number;
    label: string;
    short: string;
    dayMonth: string;
    today: boolean;
}

/**
 * Week calendar: a stacked day list on phones and tablets, a seven column grid on wide screens.
 * Times are already converted to Europe/Belgrade on the server.
 */
export default defineComponent({
    name: 'WeekSchedule',
    props: {
        days: { type: Array as PropType<DayColumn[]>, required: true },
        sessions: { type: Array as PropType<SessionItem[]>, required: true },
        showLocation: { type: Boolean, default: true },
        hideEmptyOnMobile: { type: Boolean, default: false },
        /** The page already shows one demo notice, so cards stay quiet. */
        hideDemoBadges: { type: Boolean, default: false },
    },
    computed: {
        byDay(): Record<string, SessionItem[]> {
            const map: Record<string, SessionItem[]> = {};
            for (const session of this.sessions) {
                (map[session.date] ??= []).push(session);
            }
            for (const list of Object.values(map)) {
                list.sort((a, b) => a.start.localeCompare(b.start));
            }
            return map;
        },
    },
});
</script>
