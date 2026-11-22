<template>
    <div>
        <PageHead
            :title="page.title"
            :lead="page.lead || ''"
            :kicker="$t('nav.schedule')"
            :crumbs="[{ label: page.title }]"
        />

        <section class="fs-section fs-section--tight">
            <div class="container-xxl">
                <form class="fs-filters" role="search" :aria-label="$t('nav.schedule')" @submit.prevent="apply">
                    <div>
                        <label class="form-label small fw-bold" for="f-location">{{
                            $t('schedule.filter_location')
                        }}</label>
                        <select id="f-location" v-model="local.location" class="form-select" @change="apply">
                            <option :value="null">{{ $t('schedule.all_locations') }}</option>
                            <option v-for="option in options.locations" :key="option.value" :value="option.value">
                                {{ option.label }}{{ option.demo ? ` (${$t('demo')})` : '' }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label small fw-bold" for="f-program">{{ $t('schedule.filter_type') }}</label>
                        <select id="f-program" v-model="local.program" class="form-select" @change="apply">
                            <option :value="null">{{ $t('schedule.all_types') }}</option>
                            <option v-for="option in options.programs" :key="option.value" :value="option.value">
                                {{ option.label }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label small fw-bold" for="f-trainer">{{
                            $t('schedule.filter_trainer')
                        }}</label>
                        <select id="f-trainer" v-model="local.trainer" class="form-select" @change="apply">
                            <option :value="null">{{ $t('schedule.all_trainers') }}</option>
                            <option v-for="option in options.trainers" :key="option.value" :value="option.value">
                                {{ option.label }}
                            </option>
                        </select>
                    </div>
                    <noscript
                        ><button type="submit" class="fs-btn fs-btn--sm">{{ $t('schedule.apply') }}</button></noscript
                    >
                </form>

                <div class="fs-schedule__bar">
                    <div class="fs-schedule__week">
                        <Link
                            class="fs-iconbtn"
                            :href="weekHref(week.prev)"
                            :aria-label="$t('schedule.prev_week')"
                            preserve-scroll
                        >
                            <ArrowIcon direction="left" class-name="" />
                        </Link>
                        <strong aria-live="polite">{{ week.label }}</strong>
                        <Link
                            class="fs-iconbtn"
                            :href="weekHref(week.next)"
                            :aria-label="$t('schedule.next_week')"
                            preserve-scroll
                        >
                            <ArrowIcon class-name="" />
                        </Link>
                        <Link
                            v-if="!week.isCurrent"
                            class="fs-btn fs-btn--ghost fs-btn--sm ms-2"
                            :href="weekHref(null)"
                            preserve-scroll
                        >
                            {{ $t('schedule.this_week') }}
                        </Link>
                    </div>
                    <Link v-if="isFiltered" :href="$url('schedule')" class="fs-link-arrow">{{
                        $t('schedule.reset')
                    }}</Link>
                </div>

                <p v-if="hasDemo" class="fs-note mb-4">{{ $t('schedule.demo_note') }}</p>

                <WeekSchedule
                    v-if="sessions.length"
                    hide-demo-badges
                    :days="days"
                    :sessions="sessions"
                    :show-location="!filters.location"
                />
                <div v-else class="fs-panel text-center py-5">
                    <p class="lead mb-3">{{ $t('schedule.empty_week') }}</p>
                    <Link v-if="isFiltered" :href="$url('schedule')" class="fs-btn fs-btn--dark fs-btn--sm">{{
                        $t('schedule.reset')
                    }}</Link>
                </div>

                <p class="small text-soft mt-4 mb-0">{{ $t('schedule.timezone_note') }}</p>
            </div>
        </section>
    </div>
</template>

<script lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import PageHead from '@/components/public/PageHead.vue';
import WeekSchedule, { type DayColumn } from '@/components/public/WeekSchedule.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { PagePayload, SessionItem } from '@/types/content';

interface Filters {
    location: string | null;
    program: string | null;
    trainer: string | null;
}

interface Option {
    value: string;
    label: string;
    demo?: boolean;
}

export default defineComponent({
    name: 'SchedulePage',
    components: { Link, ArrowIcon, PageHead, WeekSchedule },
    layout: PublicLayout,
    props: {
        page: { type: Object as PropType<PagePayload>, required: true },
        week: {
            type: Object as PropType<{
                start: string;
                end: string;
                label: string;
                iso: string;
                prev: string;
                next: string;
                current: string;
                isCurrent: boolean;
            }>,
            required: true,
        },
        days: { type: Array as PropType<DayColumn[]>, required: true },
        sessions: { type: Array as PropType<SessionItem[]>, default: () => [] },
        filters: { type: Object as PropType<Filters>, required: true },
        options: {
            type: Object as PropType<{ locations: Option[]; programs: Option[]; trainers: Option[] }>,
            required: true,
        },
        hasDemo: { type: Boolean, default: false },
    },
    data() {
        return {
            local: { ...this.filters } as Filters,
        };
    },
    computed: {
        isFiltered(): boolean {
            return Boolean(this.filters.location || this.filters.program || this.filters.trainer);
        },
    },
    watch: {
        filters: {
            handler(value: Filters) {
                this.local = { ...value };
            },
            deep: true,
        },
    },
    methods: {
        query(week: string | null, filters: Filters): string {
            const params = new URLSearchParams();
            if (week) params.set('week', week);
            if (filters.location) params.set('location', filters.location);
            if (filters.program) params.set('program', filters.program);
            if (filters.trainer) params.set('trainer', filters.trainer);
            const query = params.toString();
            return query ? `?${query}` : '';
        },
        weekHref(week: string | null): string {
            return `${this.$url('schedule')}${this.query(week, this.filters)}`;
        },
        apply(): void {
            const week = this.week.isCurrent ? null : this.week.iso;
            router.get(
                `${this.$url('schedule')}${this.query(week, this.local)}`,
                {},
                { preserveScroll: true, preserveState: true },
            );
        },
    },
});
</script>
