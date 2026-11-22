import { describe, expect, it } from 'vitest';
import WeekSchedule from '@/components/public/WeekSchedule.vue';
import type { SessionItem } from '@/types/content';
import { mountPage } from './helpers';

const day = { date: '2026-11-29', weekday: 7, label: 'Nedelja', short: 'Ned', dayMonth: '29.11.', today: false };

function session(overrides: Partial<SessionItem>): SessionItem {
    return {
        id: 1,
        date: '2026-11-29',
        weekday: 7,
        start: '14:00',
        end: '14:50',
        iso: '2026-11-29T14:00:00+01:00',
        minutes: 50,
        type: 'Kick Box',
        typeSlug: 'kick-box',
        trainer: null,
        location: 'Centar',
        locationSlug: 'centar-pancevo',
        cancelled: false,
        cancellationReason: null,
        note: null,
        full: false,
        demo: false,
        ...overrides,
    };
}

describe('WeekSchedule', () => {
    it('shows a class note under the session', () => {
        const wrapper = mountPage(WeekSchedule, {
            props: { days: [day], sessions: [session({ note: 'Sparing za takmičare' })] },
        });

        expect(wrapper.find('.fs-session__note').text()).toBe('Sparing za takmičare');
        expect(wrapper.find('.fs-session__time').text()).toBe('14:00-14:50');
    });

    it('renders no note element without a note or for a cancelled class', () => {
        const wrapper = mountPage(WeekSchedule, {
            props: {
                days: [day],
                sessions: [
                    session({ id: 1 }),
                    session({
                        id: 2,
                        start: '11:00',
                        end: '12:00',
                        cancelled: true,
                        note: 'Open mat, u dogovoru sa grupom',
                    }),
                ],
            },
        });

        expect(wrapper.findAll('.fs-session')).toHaveLength(2);
        expect(wrapper.find('.fs-session__note').exists()).toBe(false);
    });
});
