import type { Page } from '@inertiajs/core';

type Dict = Record<string, string>;

/** Replace :name placeholders, Laravel style. */
export function interpolate(text: string, replacements: Record<string, string | number> = {}): string {
    return Object.entries(replacements).reduce(
        (carry, [name, value]) => carry.replaceAll(`:${name}`, String(value)),
        text,
    );
}

const NBSP = '\u00A0';

/**
 * Names and figures that must not break across two lines on a phone ("Fit / Sport One / Pass",
 * "Tae / Bo", "1.100 / m²", a phone number split in half): the spaces inside them become
 * no-break spaces. The text reads exactly the same.
 */
export function keepTogether(text: string): string {
    return text
        .replace(/\b(Fit|One|Tae|Big) (Sport|Pass|Bo|Fashion)\b/g, `$1${NBSP}$2`)
        .replace(/(\d) (m²|RSD)/g, `$1${NBSP}$2`)
        .replace(/\+381(?: \d+)+/g, (phone) => phone.replaceAll(' ', NBSP));
}

export function translate(dict: Dict | undefined, key: string, replacements?: Record<string, string | number>): string {
    const value = dict?.[key];
    return keepTogether(interpolate(value ?? key, replacements));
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
