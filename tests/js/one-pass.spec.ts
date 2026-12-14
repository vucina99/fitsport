import { describe, expect, it } from 'vitest';
import OnePassBand from '@/components/public/OnePassBand.vue';
import OnePassLogo from '@/components/public/OnePassLogo.vue';
import PriceList from '@/components/public/PriceList.vue';
import OnePass from '@/pages/public/OnePass.vue';
import type {
    OnePassClass,
    OnePassOffer,
    OnePassPlan,
    OnePassStudentPlan,
    PriceGroup,
    PricePlanItem,
} from '@/types/content';
import { mountPage, pagePayload } from './helpers';

function plan(overrides: Partial<PricePlanItem> = {}): PricePlanItem {
    return {
        id: 1,
        name: 'Mesečna članarina',
        description: null,
        conditions: null,
        price: 5000,
        priceFormatted: '5.000',
        unit: 'month',
        commitmentMonths: null,
        commitmentTotalFormatted: null,
        featured: false,
        demo: false,
        needsConfirmation: false,
        validFrom: null,
        ...overrides,
    };
}

function instalment(months: number, price: number, id: number): OnePassPlan {
    const total = price * months;
    const fmt = (n: number) => n.toLocaleString('de-DE');
    return {
        ...plan({
            id,
            name: `One Pass, ${months} meseci`,
            price,
            priceFormatted: fmt(price),
            commitmentMonths: months,
        }),
        months,
        total,
        totalFormatted: fmt(total),
        monthlySaving: 5000 - price,
        monthlySavingFormatted: fmt(5000 - price),
        savingPercent: Math.round(((5000 - price) / 5000) * 100),
        saving: (5000 - price) * months,
        savingFormatted: fmt((5000 - price) * months),
    };
}

function student(): OnePassStudentPlan {
    return {
        ...instalment(12, 2600, 17),
        name: 'Studentski One Pass, 12 meseci',
        conditions: 'Za studente, uz važeći indeks.',
        regularMonths: 12,
        belowRegular: 400,
        belowRegularFormatted: '400',
    };
}

function offer(overrides: Partial<OnePassOffer> = {}): OnePassOffer {
    const twelve = instalment(12, 3000, 11);
    return {
        location: 'Big Fashion',
        plans: [twelve, instalment(6, 3600, 12)],
        best: twelve,
        student: student(),
        monthly: plan(),
        annual: {
            ...plan({ id: 13, name: 'Godišnja članarina', price: 33000, priceFormatted: '33.000', unit: 'year' }),
            perMonthFormatted: '2.750',
            saving: 27000,
            savingFormatted: '27.000',
        },
        day: plan({ id: 14, name: 'Dnevni trening', price: 700, priceFormatted: '700', unit: 'day' }),
        group: [
            plan({
                id: 15,
                name: 'Tae Bo',
                price: 4000,
                priceFormatted: '4.000',
                onePassRates: [
                    { months: 12, price: 3000, priceFormatted: '3.000' },
                    { months: 6, price: 3600, priceFormatted: '3.600' },
                ],
            }),
            plan({ id: 16, name: 'Hatha Yoga', price: 4000, priceFormatted: '4.000' }),
        ],
        yearly: [
            { key: 'monthly', label: 'One Pass, 1 mesec', amount: 60000, formatted: '60.000', savingFormatted: null },
            {
                key: 'one-pass',
                label: 'One Pass, 12 meseci',
                amount: 36000,
                formatted: '36.000',
                savingFormatted: '24.000',
            },
            {
                key: 'annual',
                label: 'Godišnja članarina',
                amount: 33000,
                formatted: '33.000',
                savingFormatted: '27.000',
            },
        ],
        demo: false,
        ...overrides,
    };
}

const classes: OnePassClass[] = [
    {
        type: 'Tae Bo',
        slug: 'tae-bo',
        trainer: 'Anja Obradović',
        demo: false,
        included: true,
        slots: [
            { time: '09:00', days: [1, 3, 5, 6] },
            { time: '20:00', days: [1, 3] },
        ],
    },
    {
        type: 'Hatha Yoga',
        slug: 'hatha-yoga',
        trainer: 'Dragana Stanojević',
        demo: false,
        included: false,
        slots: [{ time: '19:30', days: [4, 7] }],
    },
];

describe('OnePassLogo', () => {
    it('picks the badge for the background and names it', () => {
        const dark = mountPage(OnePassLogo);
        expect(dark.attributes('src')).toBe('/img/onepass/one-pass-dark.svg');
        expect(dark.attributes('alt')).toBe('Fit Sport One Pass');

        const light = mountPage(OnePassLogo, { props: { tone: 'light', alt: 'Fit Sport One Pass' } });
        expect(light.attributes('src')).toBe('/img/onepass/one-pass-light.svg');
        expect(light.attributes('alt')).toBe('Fit Sport One Pass');
    });

    it('is hidden from assistive technology when decorative', () => {
        const wrapper = mountPage(OnePassLogo, { props: { decorative: true } });
        expect(wrapper.attributes('alt')).toBe('');
        expect(wrapper.attributes('aria-hidden')).toBe('true');
    });
});

describe('OnePassBand', () => {
    it('leads with the monthly saving of the best plan and links to the One Pass page', () => {
        const wrapper = mountPage(OnePassBand, { props: { offer: offer() } });

        expect(wrapper.find('h2').text()).toBe('home.onepass_title');
        const text = wrapper.findAll('.fs-onepass-band__text p').map((p) => p.text());
        expect(text).toEqual([
            'home.onepass_text[months=12,percent=40]',
            'home.onepass_programmes',
            'home.onepass_clubs',
            'home.onepass_payment',
        ]);
        expect(wrapper.find('a.fs-btn').attributes('href')).toBe('/one-pass');

        const rows = wrapper.findAll('.fs-onepass-ticket__row');
        expect(rows).toHaveLength(4);
        expect(rows[0]?.classes()).toContain('is-best');
        expect(rows[0]?.text()).toContain('3.000');
        expect(rows[1]?.text()).toContain('3.600');
        // Students get their own row, linking to the student section of the One Pass page.
        expect(rows[2]?.text()).toContain('2.600');
        expect(rows[2]?.classes()).not.toContain('is-best');
        const link = rows[2]?.find('a.fs-onepass-ticket__link');
        expect(link?.text()).toBe('home.onepass_student[months=12]');
        expect(link?.attributes('href')).toBe('/one-pass#studenti');
        expect(rows[3]?.classes()).toContain('is-regular');
        expect(rows[3]?.text()).toContain('5.000');
        // The single month is One Pass too, so the ticket names it like the other terms.
        expect(rows[3]?.find('.fs-onepass-ticket__name').text()).toBe('home.onepass_one_month');
    });

    it('has no student row without a student plan', () => {
        const wrapper = mountPage(OnePassBand, { props: { offer: offer({ student: null }) } });

        expect(wrapper.findAll('.fs-onepass-ticket__row')).toHaveLength(3);
        expect(wrapper.find('.fs-onepass-ticket__link').exists()).toBe(false);
    });
});

describe('OnePass page', () => {
    function mountOnePass(props: Record<string, unknown> = {}) {
        return mountPage(OnePass, {
            props: {
                page: pagePayload({ key: 'one-pass', title: 'One Pass', body: null }),
                offer: offer(),
                classes,
                classesLocation: 'Big Fashion',
                ...props,
            },
        });
    }

    it('has the badge as its only h1 and the saving headline under it', () => {
        const wrapper = mountOnePass();

        const h1 = wrapper.findAll('h1');
        expect(h1).toHaveLength(1);
        expect(h1[0]?.find('img').attributes('alt')).toBe('Fit Sport One Pass');
        expect(wrapper.find('.fs-onepass-hero__headline').text()).toBe('one_pass.headline[percent=40]');
    });

    it('shows each instalment plan with its total and saving, best plan first', () => {
        const wrapper = mountOnePass();
        const cards = wrapper.findAll('.fs-onepass-plans .fs-opcard');

        expect(cards).toHaveLength(3);
        expect(cards[0]?.classes()).toContain('fs-opcard--best');
        expect(cards[0]?.text()).toContain('one_pass.total[total=36.000]');
        expect(cards[0]?.text()).toContain('one_pass.saving[amount=24.000]');
        expect(cards[1]?.text()).toContain('one_pass.for_months[months=6]');
        expect(cards[2]?.classes()).toContain('fs-opcard--regular');
        // The full annual payment says what it saves, not a per-month split; no day pass line here.
        expect(wrapper.text()).toContain('one_pass.annual_text[price=33.000,saving=27.000]');
        expect(wrapper.text()).not.toContain('one_pass.day_text');
    });

    it('draws the yearly bars relative to the most expensive option', () => {
        const wrapper = mountOnePass();
        const fills = wrapper.findAll('.fs-yearbar__fill').map((el) => el.attributes('style'));

        expect(fills).toEqual(['width: 100%;', 'width: 60%;', 'width: 55%;']);
        // Twelve single months carry the plan's own name (owner, 04.12.2026).
        expect(wrapper.find('.fs-yearbar--monthly .fs-yearbar__label').text()).toBe('One Pass, 1 mesec');
        expect(wrapper.find('.fs-yearbar--annual').text()).toContain('one_pass.compare_saving[amount=27.000]');
    });

    it('marks which group classes One Pass covers and lists their days', () => {
        const wrapper = mountOnePass();
        const items = wrapper.findAll('.fs-onepass-classes > li');

        expect(items).toHaveLength(2);
        expect(items[0]?.find('.fs-onepass-tag').classes()).toContain('is-included');
        expect(items[0]?.text()).toContain('days_short.1, days_short.3, days_short.5, days_short.6');
        expect(items[1]?.find('.fs-onepass-tag').classes()).toContain('is-separate');
        // The separate yoga / group-price box was removed (owner, 09.12.2026).
        expect(wrapper.find('.fs-onepass-yoga').exists()).toBe(false);
    });

    it('says what Tae Bo and HIIT cost with One Pass, from the price list', () => {
        const wrapper = mountOnePass();
        const rates = 'pricing.rate[price=3.000,months=12] one_pass.or pricing.rate[price=3.600,months=6]';

        expect(wrapper.find('.fs-onepass-deal').text()).toBe(
            `one_pass.classes_deal[programmes=Tae Bo,rates=${rates},regular=4.000]`,
        );
    });

    it('walks through the sign-up as numbered steps 1 to 4', () => {
        const wrapper = mountOnePass();
        const steps = wrapper.findAll('ol.fs-opflow > li');

        expect(steps).toHaveLength(4);
        expect(steps.map((step) => step.get('.fs-opflow__num').text())).toEqual(['1', '2', '3', '4']);
        expect(steps[0]?.get('.fs-opflow__num').attributes('aria-hidden')).toBe('true');
        expect(steps.map((step) => step.get('h3').text())).toEqual([
            'one_pass.step_choose_title',
            'one_pass.step_contract_title',
            'one_pass.step_app_title',
            'one_pass.step_entry_title',
        ]);
    });

    it('shows the GoFitness app with its points and both store badges, not a lone button', () => {
        const wrapper = mountOnePass();
        const panel = wrapper.get('.fs-opapp');

        expect(panel.attributes('role')).toBe('region');
        expect(panel.attributes('aria-labelledby')).toBe('op-app');
        expect(panel.get('#op-app').text()).toBe('one_pass.app_title');
        expect(panel.findAll('.fs-opapp__points li').map((li) => li.text())).toEqual([
            'one_pass.app_point_entry',
            'one_pass.app_point_payment',
            'one_pass.app_point_free',
        ]);
        const ios = panel.get('a[data-store="ios"]');
        const android = panel.get('a[data-store="android"]');
        expect(ios.attributes('href')).toBe('https://apps.apple.com/rs/app/gofitness-app/id1');
        expect(android.attributes('target')).toBe('_blank');
        expect(panel.get('.fs-stores').classes()).toContain('fs-stores--night');
        // The phone is an illustration only.
        expect(panel.get('.fs-opapp__visual').attributes('aria-hidden')).toBe('true');
        expect(panel.find('.fs-opphone__qr svg path').attributes('d')).toMatch(/^M0 0h1v1h-1z/);
        // The app screen carries the GoFitness logo, not the name in plain text.
        const logo = panel.get('img.fs-opphone__app');
        expect(logo.attributes('src')).toBe('/img/partneri/GoFitness-360.webp');
        expect(logo.attributes('alt')).toBe('');
        expect(wrapper.find('button.fs-btn--dark').exists()).toBe(false);
    });

    it('explains freezing in its own section: limits per term, the extension and the 7 day minimum', () => {
        const wrapper = mountOnePass();
        const section = wrapper.get('section#zamrzavanje');

        expect(section.attributes('aria-labelledby')).toBe('op-freeze');
        const terms = section.findAll('.fs-opfreeze__term');
        expect(terms.map((term) => term.get('dt').text())).toEqual([
            'one_pass.freeze_12_term',
            'one_pass.freeze_6_term',
        ]);
        expect(terms.map((term) => term.get('dd strong').text())).toEqual([
            'one_pass.freeze_12_value',
            'one_pass.freeze_6_value',
        ]);
        const viz = section.get('figure.fs-opfreeze__viz');
        expect(viz.findAll('.fs-opfreeze__seg')).toHaveLength(4);
        expect(viz.get('.fs-opfreeze__track').attributes('aria-hidden')).toBe('true');
        expect(viz.get('figcaption').text()).toBe('one_pass.freeze_extend_text');
        expect(section.findAll('.fs-opfreeze__week span')).toHaveLength(7);
        expect(section.text()).toContain('one_pass.freeze_min_text');
        expect(section.text()).toContain('one_pass.freeze_how');
    });

    it('explains ending the agreement early in its own section, with the example from the price list', () => {
        const wrapper = mountOnePass();
        const section = wrapper.get('section#raskid');

        expect(section.attributes('aria-labelledby')).toBe('op-cancel');
        expect(section.get('h2#op-cancel').text()).toBe('one_pass.cancel_title');
        expect(section.text()).toContain('one_pass.cancel_lead');
        const viz = section.get('figure.fs-opcancel__viz');
        const months = viz.findAll('.fs-opcancel__month');
        expect(months).toHaveLength(4);
        expect(months[0]!.get('.fs-opcancel__total').text()).toBe('5.000');
        expect(months[0]!.get('.is-paid').text()).toBe('3.000');
        expect(months[0]!.get('.is-extra').text()).toBe('+2.000');
        expect(viz.get('.fs-opcancel__months').attributes('aria-hidden')).toBe('true');
        expect(viz.get('figcaption').text()).toBe(
            'one_pass.cancel_viz_text[months=12,price=3.000,regular=5.000,difference=2.000]',
        );
        expect(section.text()).toContain('one_pass.cancel_terms_text');
        expect(section.text()).toContain('one_pass.cancel_call_text');
        // Sections keep alternating: freezing on white, ending the agreement on paper.
        expect(section.classes()).toContain('fs-section--paper');
        expect(wrapper.get('section#zamrzavanje').classes()).not.toContain('fs-section--paper');
    });

    it('keeps the rule for ending the agreement without a price list, but drops the example', () => {
        const wrapper = mountOnePass({ offer: null, classes: [] });
        const section = wrapper.get('section#raskid');

        expect(section.text()).toContain('one_pass.cancel_lead');
        expect(section.find('figure').exists()).toBe(false);
    });

    it('lists every club and answers the questions, including the annual price', () => {
        const wrapper = mountOnePass();

        expect(wrapper.findAll('.fs-onepass-clubs li')).toHaveLength(2);
        const questions = wrapper.findAll('.fs-faq summary').map((el) => el.text());
        expect(questions).toContain('one_pass.q_annual');
        expect(questions).toContain('one_pass.q_cancel');
        expect(wrapper.text()).toContain('one_pass.a_cancel[regular=5.000,months=12,price=3.000,difference=2.000]');
        expect(wrapper.text()).toContain('one_pass.a_clubs[club=Big Fashion]');
    });

    it('gives students their own section with the text, the price and the saving', () => {
        const wrapper = mountOnePass();
        const section = wrapper.find('section#studenti');

        expect(section.attributes('aria-labelledby')).toBe('op-students');
        expect(section.find('h2').text()).toBe('one_pass.student_title');
        expect(section.findAll('.fs-onepass-student__text p').map((p) => p.text())).toEqual([
            'one_pass.student_p1',
            'one_pass.student_p2',
            'one_pass.student_p3',
        ]);
        const card = section.find('.fs-opcard');
        expect(card.find('h3').text()).toBe('Studentski One Pass, 12 meseci');
        expect(card.find('.fs-numeral').text()).toBe('2.600');
        expect(card.text()).toContain('one_pass.total[total=31.200]');
        expect(card.text()).toContain('one_pass.saving[amount=28.800]');
        expect(card.text()).toContain('one_pass.student_below[amount=400,months=12]');
        expect(card.text()).toContain('Za studente, uz važeći indeks.');
        expect(card.find('a.fs-btn').attributes('href')).toBe('/contact');
    });

    it('leaves the student section out without a student plan', () => {
        const wrapper = mountOnePass({ offer: offer({ student: null }) });

        expect(wrapper.find('#studenti').exists()).toBe(false);
        expect(wrapper.findAll('.fs-onepass-plans .fs-opcard')).toHaveLength(3);
    });

    it('still renders without an offer', () => {
        const wrapper = mountOnePass({ offer: null, classes: [] });

        expect(wrapper.find('.fs-onepass-hero__headline').exists()).toBe(false);
        expect(wrapper.findAll('.fs-opcard')).toHaveLength(0);
        expect(wrapper.findAll('.fs-faq summary').map((el) => el.text())).not.toContain('one_pass.q_annual');
        expect(wrapper.findAll('.fs-faq summary').map((el) => el.text())).not.toContain('one_pass.q_cancel');
    });
});

describe('PriceList with One Pass', () => {
    it('shows the badge, the link and the commitment total for the One Pass group', () => {
        const groups: PriceGroup[] = [
            {
                key: 'one-pass',
                title: 'One Pass',
                description: 'Članarina na 6 ili 12 meseci',
                plans: [
                    plan({
                        id: 1,
                        name: 'One Pass, 12 meseci',
                        price: 3000,
                        priceFormatted: '3.000',
                        commitmentMonths: 12,
                        commitmentTotalFormatted: '36.000',
                        featured: true,
                    }),
                ],
            },
            { key: 'clanarine', title: 'Članarine', description: null, plans: [plan({ id: 2 })] },
        ];
        const wrapper = mountPage(PriceList, { props: { groups } });
        const [onePass, memberships] = wrapper.findAll('.fs-pricegroup');

        expect(onePass?.find('h3 img').attributes('alt')).toBe('One Pass');
        expect(onePass?.find('a').attributes('href')).toBe('/one-pass');
        expect(onePass?.text()).toContain('pricing.commitment[months=12,total=36.000]');
        expect(memberships?.find('h3').text()).toBe('Članarine');
        expect(memberships?.find('.fs-price-row__note--commitment').exists()).toBe(false);
    });

    it('links the student group to the student section of the One Pass page', () => {
        const groups: PriceGroup[] = [
            {
                key: 'studenti',
                title: 'Za studente',
                description: null,
                plans: [
                    plan({
                        id: 3,
                        name: 'Studentski One Pass, 12 meseci',
                        price: 2600,
                        priceFormatted: '2.600',
                        commitmentMonths: 12,
                        commitmentTotalFormatted: '31.200',
                    }),
                ],
            },
        ];
        const group = mountPage(PriceList, { props: { groups } }).find('.fs-pricegroup');

        expect(group.find('h3').text()).toBe('Za studente');
        expect(group.find('h3 img').exists()).toBe(false);
        const link = group.find('a.fs-link-arrow');
        expect(link.text()).toBe('pricing.student_more');
        expect(link.attributes('href')).toBe('/one-pass#studenti');
        expect(group.text()).toContain('pricing.commitment[months=12,total=31.200]');
    });

    it('shows the One Pass rates next to the price of a class One Pass covers', () => {
        const groups: PriceGroup[] = [
            {
                key: 'grupni',
                title: 'Grupni programi',
                description: null,
                plans: [
                    plan({
                        id: 5,
                        name: 'HIIT',
                        onePassRates: [
                            { months: 12, price: 3000, priceFormatted: '3.000' },
                            { months: 6, price: 3600, priceFormatted: '3.600' },
                        ],
                    }),
                    plan({ id: 6, name: 'Hatha Yoga' }),
                ],
            },
        ];
        const rows = mountPage(PriceList, { props: { groups } }).findAll('.fs-price-row');

        expect(rows[0]?.find('.fs-price-row__onepass-label').text()).toBe('pricing.with_one_pass');
        expect(rows[0]?.findAll('.fs-price-row__rate').map((rate) => rate.text())).toEqual([
            '3.000 rsd pricing.rate_term[months=12]',
            '3.600 rsd pricing.rate_term[months=6]',
        ]);
        expect(rows[1]?.find('.fs-price-row__onepass').exists()).toBe(false);
    });

    it('shows FitPass as a card with a tick where it is accepted and a grey cross where it is not', () => {
        const groups: PriceGroup[] = [
            {
                key: 'dnevni',
                title: 'Bez članarine',
                description: null,
                note: 'FitPass kartica važi u teretani Centar.',
                noteKind: 'fitpass',
                plans: [plan({ id: 7 })],
            },
        ];
        const yes = mountPage(PriceList, { props: { groups } });

        expect(yes.find('.fs-pricegroup__note').exists()).toBe(false);
        const card = yes.find('.fs-fitpass-card');
        const logo = card.find('img.fs-fitpass-card__logo');
        expect(logo.attributes('src')).toBe('/img/fitpass/fitpass-app-icon-120.webp');
        expect(logo.attributes('alt')).toBe('FitPass');
        // Only the sentence, no separate heading.
        expect(card.find('strong').exists()).toBe(false);
        expect(card.find('.fs-fitpass-card__text').text()).toBe('FitPass kartica važi u teretani Centar.');
        expect(card.classes()).not.toContain('fs-fitpass-card--no');
        const tick = card.find('.fs-fitpass-card__check path').attributes('d');

        const no = mountPage(PriceList, {
            props: {
                groups: [{ ...groups[0], note: 'FitPass kartica ne važi u teretani Misa.', noteKind: 'fitpass-no' }],
            },
        });
        const grey = no.find('.fs-fitpass-card');
        expect(grey.classes()).toContain('fs-fitpass-card--no');
        expect(grey.find('.fs-fitpass-card__text').text()).toBe('FitPass kartica ne važi u teretani Misa.');
        expect(grey.find('.fs-fitpass-card__check path').attributes('d')).not.toBe(tick);
    });

    it('shows a gym note under the group heading, even when the gym has no plans in it', () => {
        const groups: PriceGroup[] = [
            {
                key: 'grupni',
                title: 'Grupni programi',
                description: null,
                note: 'Grupni treninzi u teretani Centar stižu uskoro.',
                plans: [],
            },
            { key: 'dnevni', title: 'Bez članarine', description: null, note: null, plans: [plan({ id: 4 })] },
        ];
        const wrapper = mountPage(PriceList, { props: { groups } });
        const [group, day] = wrapper.findAll('.fs-pricegroup');

        const note = group?.find('.fs-pricegroup__note');
        // A gym without these classes shows the heading and the note, and no prices.
        expect(group?.find('h3').text()).toBe('Grupni programi');
        expect(note?.text()).toBe('Grupni treninzi u teretani Centar stižu uskoro.');
        expect(group?.findAll('.fs-price-row')).toHaveLength(0);
        expect(day?.find('.fs-pricegroup__note').exists()).toBe(false);
    });
});
