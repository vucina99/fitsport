import { describe, expect, it } from 'vitest';
import Schedule from '@/pages/public/Schedule.vue';
import type { SessionItem } from '@/types/content';
import { mountPage } from './helpers';

const days = Array.from({ length: 7 }, (_, i) => ({
    date: `2026-11-${String(16 + i).padStart(2, '0')}`,
    weekday: i + 1,
    label: `day ${i + 1}`,
    short: `d${i + 1}`,
    dayMonth: `${16 + i}.11.`,
    today: i === 5,
}));

const session: SessionItem = {
    id: 1,
    date: '2026-11-16',
    weekday: 1,
    start: '09:00',
    end: '10:00',
    iso: '2026-11-16T09:00:00+01:00',
    minutes: 60,
    type: 'Tae Bo',
    typeSlug: 'tae-bo',
    trainer: 'Anja Obradović',
    location: 'Big Fashion',
    locationSlug: 'big-fashion-pancevo',
    cancelled: false,
    cancellationReason: null,
    note: null,
    full: false,
    demo: false,
};

interface Filters {
    location: string | null;
    program: string | null;
    trainer: string | null;
}

const props = (sessions: SessionItem[], filters: Filters = { location: null, program: null, trainer: null }) => ({
    page: { key: 'schedule', title: 'Raspored', lead: null, body: null, legalDraft: false },
    days,
    sessions,
    filters,
    options: {
        locations: [{ value: 'big-fashion-pancevo', label: 'Big Fashion' }],
        programs: [{ value: 'tae-bo', label: 'Tae Bo' }],
        trainers: [{ value: 'anja-obradovic', label: 'Anja Obradović' }],
    },
});

describe('Schedule page', () => {
    it('shows the fixed weekly timetable without week navigation', () => {
        const wrapper = mountPage(Schedule, { props: props([session]) });

        // The classes are the same every week, so there is nothing to page through.
        expect(wrapper.find('.fs-schedule__week').text()).toBe('schedule.every_week');
        expect(wrapper.find('[aria-label="schedule.prev_week"]').exists()).toBe(false);
        expect(wrapper.find('[aria-label="schedule.next_week"]').exists()).toBe(false);
        expect(wrapper.find('a[href*="week="]').exists()).toBe(false);
        expect(wrapper.text()).toContain('Tae Bo');
        expect(wrapper.text()).toContain('Anja Obradović');
    });

    it('says once that no classes match and offers a reset link when a filter leaves none', () => {
        const wrapper = mountPage(Schedule, {
            props: props([], { location: 'big-fashion-pancevo', program: 'tae-bo', trainer: null }),
        });

        const panel = wrapper.get('.fs-week-soon__panel');
        expect(panel.get('h3').text()).toBe('schedule.empty_week');
        expect(panel.get('a[href="/schedule"]').text()).toBe('schedule.reset');
        expect(wrapper.findAll('.fs-week-soon__days li')).toHaveLength(7);
        expect(wrapper.find('.fs-week').exists()).toBe(false);
    });

    it('says the timetable is coming soon for a club without classes, with a way back to all clubs', () => {
        const wrapper = mountPage(Schedule, {
            props: props([], { location: 'big-fashion-pancevo', program: null, trainer: null }),
        });

        const panel = wrapper.get('.fs-week-soon__panel');
        expect(panel.get('h3').text()).toBe('schedule.soon');
        expect(panel.get('a[href="/schedule"]').text()).toBe('schedule.reset');
    });

    it('says the timetable is coming soon when there are no classes at all', () => {
        const wrapper = mountPage(Schedule, { props: props([]) });

        const panel = wrapper.get('.fs-week-soon__panel');
        expect(panel.get('h3').text()).toBe('schedule.soon');
        expect(panel.find('a').exists()).toBe(false);
    });
});
