// Small SSR safe helpers shared by the editorial content pages.

const DIACRITICS: Record<string, string> = { č: 'c', ć: 'c', š: 's', ž: 'z', đ: 'dj' };

/** URL fragment friendly slug, Serbian Latin aware (č -> c, đ -> dj). */
export function slugify(text: string): string {
    return text
        .toLowerCase()
        .replace(/[čćšžđ]/g, (char) => DIACRITICS[char] ?? char)
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');
}

const ENTITIES: Record<string, string> = { amp: '&', lt: '<', gt: '>', quot: '"', '#39': "'", apos: "'", nbsp: ' ' };

/** Plain text of an HTML fragment (tags removed, common entities decoded). */
export function htmlToText(html: string): string {
    return html
        .replace(/<[^>]*>/g, '')
        .replace(/&(amp|lt|gt|quot|#39|apos|nbsp);/g, (_match, name: string) => ENTITIES[name] ?? '')
        .replace(/\s+/g, ' ')
        .trim();
}

export interface Heading {
    id: string;
    text: string;
}

/**
 * Give every <h2> in sanitized CMS HTML a stable id and return the headings.
 * Pure string work, so server and client render identical markup.
 */
export function anchorHeadings(html: string, prefix = 'section'): { html: string; headings: Heading[] } {
    const headings: Heading[] = [];
    const used = new Set<string>();
    const output = html.replace(
        /<h2(\s[^>]*)?>([\s\S]*?)<\/h2>/gi,
        (match: string, attrs: string | undefined, inner: string) => {
            const text = htmlToText(inner);
            if (!text) {
                return match;
            }
            const existing = /\sid\s*=\s*["']([^"']+)["']/i.exec(attrs ?? '')?.[1];
            let id = existing ?? (slugify(text) || `${prefix}-${headings.length + 1}`);
            if (!existing) {
                const base = id;
                let n = 2;
                while (used.has(id)) {
                    id = `${base}-${n++}`;
                }
            }
            used.add(id);
            headings.push({ id, text });
            return existing ? match : `<h2${attrs ?? ''} id="${id}">${inner}</h2>`;
        },
    );

    return { html: output, headings };
}

/** Two digit index used in editorial numbering (01, 02, ...). */
export function pad(value: number): string {
    return String(value).padStart(2, '0');
}
