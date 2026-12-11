import type { SharedProps } from './models';

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: SharedProps;
    }
}

declare module 'vue' {
    interface ComponentCustomProperties {
        /** Translate a UI string from the shared `t` dictionary. */
        $t: (key: string, replacements?: Record<string, string | number>) => string;
        /** Content text with brand names, units and phone numbers kept on one line (no-break spaces). */
        $nb: (text: string) => string;
        /** Build a public URL for the current locale from the shared `urls` map. */
        $url: (key: string, params?: Record<string, string | number>) => string;
        /** Admin route helper backed by Ziggy (admin pages only). */
        $route: (name: string, params?: unknown) => string;
    }
}

export {};
