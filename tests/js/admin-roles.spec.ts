import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import AdminLayout from '@/layouts/AdminLayout.vue';
import UserForm from '@/pages/admin/users/Form.vue';
import type { AdminPermissions } from '@/types/models';

const LinkStub = { name: 'Link', props: ['href'], template: '<a :href="href"><slot /></a>' };

const PERMISSIONS: Record<string, AdminPermissions> = {
    admin: { manageContent: true, manageUsers: true, useInbox: true, manageSettings: true },
    editor: { manageContent: true, manageUsers: false, useInbox: true, manageSettings: false },
    reception: { manageContent: false, manageUsers: false, useInbox: true, manageSettings: false },
};

const LABELS: Record<string, string> = { admin: 'Administrator', editor: 'Urednik', reception: 'Recepcija' };

function page(role: string | null, extra: Record<string, unknown> = {}) {
    return {
        url: '/admin',
        props: {
            auth: role
                ? {
                      user: { id: 1, name: 'Test Korisnik', email: 't@example.test', role, roleLabel: LABELS[role] },
                      permissions: PERMISSIONS[role],
                  }
                : { user: null },
            flash: {},
            errors: {},
            adminBadges: { messages: 2, complaints: 1 },
            ziggy: { location: 'http://localhost/admin' },
            ...extra,
        },
    };
}

const route = (name: string) => `/${name.replace(/\./g, '/')}`;

function mountLayout(role: string | null) {
    return mount(AdminLayout, {
        props: { title: 'Test' },
        global: {
            mocks: { $page: page(role), $route: route },
            stubs: { Link: LinkStub, Head: true },
        },
    });
}

function navLabels(wrapper: ReturnType<typeof mountLayout>): string[] {
    return wrapper.findAll('.adm-side__nav .adm-side__link').map((link) => link.text().replace(/\d+$/, '').trim());
}

describe('AdminLayout navigation by role', () => {
    it('shows everything, including Korisnici under Podešavanja, to administrators', () => {
        const wrapper = mountLayout('admin');
        const labels = navLabels(wrapper);

        expect(labels).toEqual(
            expect.arrayContaining([
                'Lokacije',
                'Cenovnik',
                'Poruke',
                'Prevodi',
                'SEO i preusmerenja',
                'Podešavanja sajta',
                'Korisnici',
                'Dnevnik aktivnosti',
            ]),
        );
        const groups = wrapper.findAll('.adm-side__group').map((g) => g.text());
        expect(groups).toContain('Podešavanja');
        expect(labels.indexOf('Korisnici')).toBeGreaterThan(labels.indexOf('Podešavanja sajta'));
    });

    it('hides users, settings, redirects and the activity log from editors', () => {
        const labels = navLabels(mountLayout('editor'));

        expect(labels).toEqual(expect.arrayContaining(['Lokacije', 'Novosti', 'Raspored', 'Poruke', 'Prevodi']));
        for (const hidden of ['Korisnici', 'Podešavanja sajta', 'SEO i preusmerenja', 'Dnevnik aktivnosti']) {
            expect(labels).not.toContain(hidden);
        }
    });

    it('shows only the dashboard and the inbox to reception, with empty groups removed', () => {
        const wrapper = mountLayout('reception');

        expect(navLabels(wrapper)).toEqual(['Kontrolna tabla', 'Poruke', 'Žalbe i sugestije']);
        expect(wrapper.findAll('.adm-side__group').map((g) => g.text())).toEqual(['Pregled', 'Prijemno sanduče']);
    });

    it('falls back to the dashboard only when permissions are missing', () => {
        expect(navLabels(mountLayout(null))).toEqual(['Kontrolna tabla']);
    });

    it('shows the role and a Moj nalog link in the sidebar footer', () => {
        const foot = mountLayout('reception').get('.adm-side__foot');

        expect(foot.text()).toContain('Test Korisnik');
        expect(foot.text()).toContain('Recepcija');
        expect(foot.get('a[href="/admin/account/edit"]').text()).toBe('Moj nalog');
    });
});

describe('User form', () => {
    const roles = [
        { value: 'admin', label: 'Administrator', description: 'Pun pristup.' },
        { value: 'editor', label: 'Urednik', description: 'Sadržaj i prijemno sanduče.' },
        { value: 'reception', label: 'Recepcija', description: 'Samo prijemno sanduče.' },
    ];

    const mountForm = (account: InstanceType<typeof UserForm>['$props']['account']) =>
        mount(UserForm, {
            props: { account, roles, minPassword: 12 },
            global: {
                mocks: { $page: page('admin'), $route: route },
                stubs: { Link: LinkStub, Head: true },
            },
        });

    it('starts a new account with the least privileged role and requires a password', () => {
        const wrapper = mountForm(null);

        expect((wrapper.get('#role-reception').element as HTMLInputElement).checked).toBe(true);
        expect(wrapper.get('#password').attributes('required')).toBeDefined();
        expect(wrapper.get('#password').attributes('autocomplete')).toBe('new-password');
        expect(wrapper.text()).toContain('Najmanje 12 znakova.');
        // Every role choice has a visible description.
        expect(wrapper.findAll('.adm-role-option__text')).toHaveLength(3);
    });

    it('locks role and active flag on the own account and explains why', () => {
        const reason = 'Ne možete menjati ulogu, deaktivirati ili obrisati sopstveni nalog.';
        const wrapper = mountForm({
            id: 1,
            name: 'Admin',
            email: 'admin@example.test',
            role: 'admin',
            is_active: true,
            last_login: '22.11.2026. 10:00',
            created: '01.11.2026. 09:00',
            is_self: true,
            role_locked: reason,
            active_locked: reason,
        });

        for (const role of ['admin', 'editor', 'reception']) {
            expect(wrapper.get(`#role-${role}`).attributes('disabled')).toBeDefined();
        }
        expect(wrapper.get('#is_active').attributes('disabled')).toBeDefined();
        expect(wrapper.get('#role-locked').text()).toBe(reason);
        expect(wrapper.get('#password').attributes('required')).toBeUndefined();
        expect(wrapper.text()).toContain('22.11.2026. 10:00');
        expect((wrapper.get('#password').element as HTMLInputElement).value).toBe('');
    });
});
