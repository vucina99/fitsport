import type { App } from 'vue';
import type { Page } from '@inertiajs/core';
import { route as ziggyRoute, type Config as ZiggyConfig } from 'ziggy-js';
import { buildUrl, keepTogether, translate } from '@/lib/i18n';

type WithPage = { $page: Page };

/**
 * Global helpers for Options API components: $t, $url, $route and $nb.
 * They read from the current Inertia page so they stay SSR safe
 * (no module level state shared between requests).
 */
export default {
    install(app: App): void {
        app.config.globalProperties.$t = function (
            this: WithPage,
            key: string,
            replacements?: Record<string, string | number>,
        ) {
            return translate(this.$page?.props?.t as Record<string, string> | undefined, key, replacements);
        };
        app.config.globalProperties.$nb = keepTogether;
        app.config.globalProperties.$url = function (
            this: WithPage,
            key: string,
            params?: Record<string, string | number>,
        ) {
            return buildUrl(this.$page?.props?.urls as Record<string, string> | undefined, key, params);
        };
        app.config.globalProperties.$route = function (this: WithPage, name: string, params?: unknown) {
            const config = this.$page?.props?.ziggy as ZiggyConfig | undefined;
            // eslint-disable-next-line @typescript-eslint/no-explicit-any
            return ziggyRoute(name, params as any, false, config);
        };
    },
};
