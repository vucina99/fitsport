<template>
    <div class="adm">
        <Head>
            <title>{{ title ? `${title} | Fit Sport CMS` : 'Fit Sport CMS' }}</title>
            <meta head-key="robots" name="robots" content="noindex, nofollow" />
        </Head>
        <a class="adm-skip" href="#adm-main">Preskoči na sadržaj</a>
        <aside id="adm-side" class="adm-side" :class="{ 'is-open': sideOpen }" aria-label="Administracija">
            <Link :href="$route('admin.dashboard')" class="adm-side__brand">
                <img src="/img/logoes/09_FS_monogram_negativ.png" alt="" width="34" height="34" />
                <span>Fit Sport CMS</span>
            </Link>
            <nav class="adm-side__nav" aria-label="CMS meni">
                <template v-for="group in nav" :key="group.label">
                    <p class="adm-side__group">{{ group.label }}</p>
                    <Link
                        v-for="item in group.items"
                        :key="item.route"
                        :href="routeOrHash(item.route)"
                        class="adm-side__link"
                        :aria-current="isActive(item.route) ? 'page' : undefined"
                    >
                        <span>{{ item.label }}</span>
                        <span v-if="item.badge" class="adm-badge" :aria-label="`${item.badge} novih`">{{
                            item.badge
                        }}</span>
                    </Link>
                </template>
            </nav>
            <div class="adm-side__foot">
                <div class="adm-side__user">
                    <span class="adm-side__user-name">{{ user?.name }}</span>
                    <span v-if="user?.roleLabel" class="adm-side__user-role">{{ user.roleLabel }}</span>
                </div>
                <Link
                    :href="routeOrHash('admin.account.edit')"
                    class="d-block"
                    :aria-current="isActive('admin.account.edit') ? 'page' : undefined"
                    >Moj nalog</Link
                >
                <a href="/" target="_blank" rel="noopener" class="d-block mb-2 text-white-50">Otvori sajt</a>
                <button type="button" @click="logout">Odjava</button>
            </div>
        </aside>
        <div v-if="sideOpen" class="adm-scrim" aria-hidden="true" @click="sideOpen = false"></div>

        <div class="adm-main">
            <header class="adm-top">
                <button
                    type="button"
                    class="adm-btn adm-btn--ghost adm-btn--sm adm-menu-toggle"
                    aria-controls="adm-side"
                    :aria-expanded="sideOpen ? 'true' : 'false'"
                    @click="sideOpen = !sideOpen"
                >
                    Meni
                </button>
                <h1>{{ title }}</h1>
                <div class="adm-top__actions">
                    <slot name="actions" />
                </div>
            </header>
            <main id="adm-main" class="adm-content" tabindex="-1">
                <div v-if="flash.success" class="alert alert-success adm-flash" role="status">{{ flash.success }}</div>
                <div v-if="flash.error" class="alert alert-danger adm-flash" role="alert">{{ flash.error }}</div>
                <slot />
            </main>
        </div>
    </div>
</template>

<script lang="ts">
import '../../css/vendor/bootstrap-admin.scss';
import '../../css/admin.css';
import { Head, Link, router } from '@inertiajs/vue3';
import { defineComponent } from 'vue';
import type { AdminPermissions, AdminUser, FlashMessages } from '@/types/models';

type Permission = keyof AdminPermissions;

interface NavItem {
    label: string;
    route: string;
    badge?: number;
    /** Hidden unless the signed-in role has this permission (the server still authorizes). */
    requires?: Permission;
}

const NO_PERMISSIONS: AdminPermissions = {
    manageContent: false,
    manageUsers: false,
    useInbox: false,
    manageSettings: false,
};

/**
 * Admin shell. Rendered as a wrapper component (not a persistent layout) so each
 * page sets its own title and header actions through props and slots.
 */
export default defineComponent({
    name: 'AdminLayout',
    components: { Head, Link },
    props: {
        title: { type: String, default: '' },
    },
    data() {
        return { sideOpen: false };
    },
    computed: {
        user(): AdminUser | null {
            return this.$page.props.auth?.user ?? null;
        },
        permissions(): AdminPermissions {
            return this.$page.props.auth?.permissions ?? NO_PERMISSIONS;
        },
        flash(): FlashMessages {
            return this.$page.props.flash ?? {};
        },
        badges(): { messages: number; complaints: number } {
            return (
                (this.$page.props.adminBadges as { messages: number; complaints: number } | null) ?? {
                    messages: 0,
                    complaints: 0,
                }
            );
        },
        nav(): { label: string; items: NavItem[] }[] {
            return this.allNav
                .map((group) => ({
                    label: group.label,
                    items: group.items.filter((item) => !item.requires || this.permissions[item.requires]),
                }))
                .filter((group) => group.items.length > 0);
        },
        allNav(): { label: string; items: NavItem[] }[] {
            return [
                { label: 'Pregled', items: [{ label: 'Kontrolna tabla', route: 'admin.dashboard' }] },
                {
                    label: 'Sadržaj',
                    items: [
                        { label: 'Lokacije', route: 'admin.locations.index', requires: 'manageContent' },
                        { label: 'Stranice', route: 'admin.pages.index', requires: 'manageContent' },
                        { label: 'Novosti', route: 'admin.news.index', requires: 'manageContent' },
                        { label: 'FAQ', route: 'admin.faqs.index', requires: 'manageContent' },
                        { label: 'Partneri', route: 'admin.partners.index', requires: 'manageContent' },
                        { label: 'Mediji i galerija', route: 'admin.media.index', requires: 'manageContent' },
                    ],
                },
                {
                    label: 'Ponuda',
                    items: [
                        { label: 'Cenovnik', route: 'admin.prices.index', requires: 'manageContent' },
                        { label: 'Programi', route: 'admin.training-types.index', requires: 'manageContent' },
                        { label: 'Treneri', route: 'admin.trainers.index', requires: 'manageContent' },
                        { label: 'Raspored', route: 'admin.sessions.index', requires: 'manageContent' },
                    ],
                },
                {
                    label: 'Prijemno sanduče',
                    items: [
                        {
                            label: 'Poruke',
                            route: 'admin.messages.index',
                            badge: this.badges.messages,
                            requires: 'useInbox',
                        },
                        {
                            label: 'Žalbe i sugestije',
                            route: 'admin.complaints.index',
                            badge: this.badges.complaints,
                            requires: 'useInbox',
                        },
                    ],
                },
                {
                    label: 'Podešavanja',
                    items: [
                        { label: 'Prevodi', route: 'admin.translations.index', requires: 'manageContent' },
                        { label: 'SEO i preusmerenja', route: 'admin.redirects.index', requires: 'manageSettings' },
                        { label: 'Podešavanja sajta', route: 'admin.settings.edit', requires: 'manageSettings' },
                        { label: 'Korisnici', route: 'admin.users.index', requires: 'manageUsers' },
                        { label: 'Dnevnik aktivnosti', route: 'admin.activity.index', requires: 'manageSettings' },
                    ],
                },
            ];
        },
    },
    methods: {
        routeOrHash(name: string): string {
            try {
                return this.$route(name);
            } catch {
                return '#';
            }
        },
        isActive(name: string): boolean {
            const current = (this.$page.props.ziggy as { location?: string } | undefined)?.location ?? '';
            const href = this.routeOrHash(name);
            if (href === '#') return false;
            const path = new URL(href, 'http://x').pathname;
            const currentPath = new URL(current || this.$page.url, 'http://x').pathname;
            return name === 'admin.dashboard' ? currentPath === path : currentPath.startsWith(path);
        },
        logout(): void {
            router.post(this.$route('admin.logout'));
        },
    },
});
</script>
