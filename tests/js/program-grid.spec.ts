import { describe, expect, it } from 'vitest';
import ProgramGrid from '@/components/public/ProgramGrid.vue';
import type { Program } from '@/types/content';
import { mountPage } from './helpers';

const program = (id: number, slug: string, extra: Partial<Program> = {}): Program => ({
    id,
    slug,
    name: `Program ${id}`,
    summary: 'Kratak opis',
    description: null,
    intensity: 2,
    duration: 60,
    demo: false,
    ...extra,
});

describe('ProgramGrid', () => {
    it('renders one card per programme, the first one as the lead card', () => {
        const wrapper = mountPage(ProgramGrid, {
            props: { programs: [program(1, 'teretana'), program(2, 'hiit'), program(3, 'nesto-novo')] },
        });
        const cards = wrapper.findAll('.fs-prog');

        expect(cards).toHaveLength(3);
        expect(cards[0]?.classes()).toContain('fs-prog--lead');
        expect(cards[1]?.classes()).not.toContain('fs-prog--lead');
        // Unknown programmes still get an icon.
        expect(cards[2]?.find('.fs-prog__icon svg path').attributes('d')).toBeTruthy();
    });

    it('links the card title to the timetable filtered by programme', () => {
        const wrapper = mountPage(ProgramGrid, { props: { programs: [program(1, 'tae-bo')] } });
        expect(wrapper.find('.fs-prog__link').attributes('href')).toBe('/schedule?program=tae-bo');
        expect(wrapper.find('h3').text()).toContain('Program 1');
    });

    it('shows duration, an accessible intensity meter and the demo badge', () => {
        const wrapper = mountPage(ProgramGrid, {
            props: { programs: [program(1, 'hiit', { intensity: 3, demo: true })] },
        });

        expect(wrapper.find('.fs-prog__time').text()).toContain('schedule.minutes[count=60]');
        expect(wrapper.find('.fs-meter').attributes('aria-label')).toContain('trainings.intensity_levels.3');
        expect(wrapper.findAll('.fs-meter i.is-on')).toHaveLength(3);
        expect(wrapper.find('.fs-demo-badge').exists()).toBe(true);
    });
    it('shows the full description and anchors each card on the trainings page', () => {
        const wrapper = mountPage(ProgramGrid, {
            props: {
                programs: [program(1, 'hiit', { description: '<p>Kratki intervali punog napora.</p>' })],
                detailed: true,
                anchors: true,
            },
        });

        expect(wrapper.find('li').attributes('id')).toBe('hiit');
        expect(wrapper.find('.fs-prog__text--rich p').text()).toBe('Kratki intervali punog napora.');
    });
});
