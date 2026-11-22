import type { Page } from '@inertiajs/core';

type Dict = Record<string, string>;

/** Replace :name placeholders, Laravel style. */
export function interpolate(text: string, replacements: Record<string, string | number> = {}): string {
    return Object.entries(replacements).reduce(
        (carry, [name, value]) => carry.replaceAll(`:${name}`, String(value)),
        text,
    );
}

export function translate(dict: Dict | undefined, key: string, replacements?: Record<string, string | number>): string {
    const value = dict?.[key];
    return interpolate(value ?? key, replacements);
}

export function buildUrl(
    urls: Record<string, string> | undefined,
    key: string,
    params: Record<string, string | number> = {},
): string {
    const pattern = urls?.[key];
    if (!pattern) {
        return '#';
    }
    return pattern.replace(/\{(\w+)\??\}/g, (_match, name: string) => encodeURIComponent(String(params[name] ?? '')));
}

export function pageDict(page: Page | undefined): Dict | undefined {
    return (page?.props as { t?: Dict } | undefined)?.t;
}
