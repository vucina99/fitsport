import { describe, expect, it } from 'vitest';
import ProgramRows from '@/components/public/ProgramRows.vue';
import type { Program } from '@/types/content';
import { mountPage } from './helpers';

const program = (id: number, extra: Partial<Program> = {}): Program => ({
    id,
    slug: `program-${id}`,
    name: `Program ${id}`,
    summary: 'Kratak opis',
    description: null,
    intensity: 2,
    duration: 60,
    demo: false,
    ...extra,
});

describe('ProgramRows', () => {
    it('names the coach of a programme', () => {
        const wrapper = mountPage(ProgramRows, { props: { programs: [program(1, { trainers: ['Anja Obradović'] })] } });
        const meta = wrapper.find('.fs-row__meta div');

        expect(meta.find('dt').text()).toBe('trainings.trainer');
        expect(meta.find('dd').text()).toBe('Anja Obradović');
    });

    it('lists several coaches under a plural label', () => {
        const wrapper = mountPage(ProgramRows, { props: { programs: [program(1, { trainers: ['Anja', 'Vlada'] })] } });
        const meta = wrapper.find('.fs-row__meta div');

        expect(meta.find('dt').text()).toBe('trainings.trainers');
        expect(meta.find('dd').text()).toBe('Anja, Vlada');
    });

    it('leaves the coach out when none is known', () => {
        const wrapper = mountPage(ProgramRows, { props: { programs: [program(1), program(2, { trainers: [] })] } });

        expect(wrapper.text()).not.toContain('trainings.trainer');
        expect(wrapper.findAll('.fs-row__meta dt').map((dt) => dt.text())).toEqual([
            'trainings.duration',
            'trainings.intensity',
            'trainings.duration',
            'trainings.intensity',
        ]);
    });
});
