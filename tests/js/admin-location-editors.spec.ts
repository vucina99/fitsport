import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import HoursEditor, { type HourRow } from '@/components/admin/HoursEditor.vue';
import LocalizedListEditor, { type LocalizedList } from '@/components/admin/LocalizedListEditor.vue';
import LocationChecklist from '@/components/admin/LocationChecklist.vue';
import SeoFieldsEditor from '@/components/admin/SeoFieldsEditor.vue';

const LinkStub = { template: '<a :href="href"><slot /></a>', props: ['href'] };

function week(): HourRow[] {
    return ['Ponedeljak', 'Utorak', 'Sreda', 'Četvrtak', 'Petak', 'Subota', 'Nedelja'].map((label, i) => ({
        day_of_week: i + 1,
        label,
        is_closed: false,
        opens_at: '06:00',
        closes_at: '23:00',
        note: { sr: '', en: '' },
    }));
}

describe('HoursEditor', () => {
    it('renders seven labelled rows and emits a closed day without mutating props', async () => {
        const rows = week();
        const wrapper = mount(HoursEditor, { props: { modelValue: rows } });

        expect(wrapper.findAll('tbody tr')).toHaveLength(7);
        expect(wrapper.find('tbody th').text()).toBe('Ponedeljak');

        await wrapper.findAll('input[type="checkbox"]')[6]!.setValue(true);
        const emitted = wrapper.emitted('update:modelValue')![0]![0] as HourRow[];
        expect(emitted[6]!.is_closed).toBe(true);
        expect(rows[6]!.is_closed).toBe(false);
    });

    it('disables times on closed days and shows server errors on the right row', () => {
        const rows = week();
        rows[2] = { ...rows[2]!, is_closed: true };
        const wrapper = mount(HoursEditor, {
            props: {
                modelValue: rows,
                errors: { 'hours.1.closes_at': 'Vreme zatvaranja mora biti posle vremena otvaranja.' },
            },
        });

        const third = wrapper.findAll('tbody tr')[2]!;
        expect(third.findAll('input[type="time"]').every((input) => (input.element as HTMLInputElement).disabled)).toBe(
            true,
        );

        const second = wrapper.findAll('tbody tr')[1]!;
        expect(second.find('.invalid-feedback').text()).toContain('posle vremena otvaranja');
        expect(second.findAll('input[type="time"]')[1]!.classes()).toContain('is-invalid');
    });
});

describe('LocalizedListEditor', () => {
    it('adds, reorders and removes highlight pairs per locale', async () => {
        const value: LocalizedList = {
            sr: [
                { title: 'Prvi', text: '' },
                { title: 'Drugi', text: '' },
            ],
            en: [],
        };
        const wrapper = mount(LocalizedListEditor, {
            props: { id: 'hl', name: 'highlights', label: 'Istaknuto', kind: 'pairs', modelValue: value },
        });

        const addButtons = wrapper.findAll('button').filter((b) => b.text().startsWith('Dodaj stavku'));
        await addButtons[1]!.trigger('click');
        expect((wrapper.emitted('update:modelValue')![0]![0] as LocalizedList).en).toEqual([{ title: '', text: '' }]);

        await wrapper.find('button[aria-label="Pomeri stavku 2 gore"]').trigger('click');
        const moved = wrapper.emitted('update:modelValue')![1]![0] as LocalizedList;
        expect(moved.sr.map((i) => (typeof i === 'string' ? i : i.title))).toEqual(['Drugi', 'Prvi']);

        await wrapper.find('button[aria-label="Ukloni stavku 1"]').trigger('click');
        expect((wrapper.emitted('update:modelValue')![2]![0] as LocalizedList).sr).toHaveLength(1);
    });

    it('shows nested validation errors for string lists and respects the max', () => {
        const wrapper = mount(LocalizedListEditor, {
            props: {
                id: 'am',
                name: 'amenities',
                label: 'Pogodnosti',
                modelValue: { sr: ['Parking'], en: [''] },
                max: 1,
                errors: { 'amenities.en.0': 'Polje pogodnost (EN) je obavezno.' },
            },
        });

        expect(wrapper.text()).toContain('Polje pogodnost (EN) je obavezno.');
        const addButtons = wrapper.findAll('button').filter((b) => b.text().startsWith('Dodaj stavku'));
        expect(addButtons.every((b) => (b.element as HTMLButtonElement).disabled)).toBe(true);
    });
});

describe('SeoFieldsEditor', () => {
    it('counts characters and warns above the recommended length', () => {
        const wrapper = mount(SeoFieldsEditor, {
            props: { title: { sr: 'a'.repeat(65), en: 'Short' }, description: { sr: '', en: '' } },
        });

        const counter = wrapper.find('#seo-title-sr-count');
        expect(counter.text()).toContain('65 / 60');
        expect(counter.classes()).toContain('text-warning-emphasis');
        expect(wrapper.find('#seo-title-en-count').classes()).not.toContain('text-warning-emphasis');
    });

    it('emits updated translations', async () => {
        const wrapper = mount(SeoFieldsEditor, {
            props: { title: { sr: '', en: '' }, description: { sr: '', en: '' } },
        });
        await wrapper.find('#seo-desc-en').setValue('English description');
        expect(wrapper.emitted('update:description')![0]![0]).toEqual({ sr: '', en: 'English description' });
    });
});

describe('LocationChecklist', () => {
    it('summarises progress and links only unfinished items', () => {
        const wrapper = mount(LocationChecklist, {
            props: {
                items: [
                    { key: 'phone', label: 'Telefon unet', ok: true, detail: '+381', link: '#kontakt' },
                    {
                        key: 'prices',
                        label: 'Bez demo cena',
                        ok: false,
                        detail: 'Demo cena: 3',
                        link: '/admin/prices?location=2',
                    },
                    { key: 'address', label: 'Adresa potvrđena', ok: false, detail: 'Nije', link: '#verifikacija' },
                ],
            },
            global: { stubs: { Link: LinkStub } },
        });

        expect(wrapper.text()).toContain('1 od 3');
        const hrefs = wrapper.findAll('a').map((a) => a.attributes('href'));
        expect(hrefs).toEqual(['/admin/prices?location=2', '#verifikacija']);
    });
});
