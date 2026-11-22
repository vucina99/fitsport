/** Server-side rule (NewsRequest::SLUG_PATTERN). */
export const SLUG_PATTERN = /^[a-z0-9]+(?:-[a-z0-9]+)*$/;

const SERBIAN: Record<string, string> = {
    č: 'c',
    ć: 'c',
    š: 's',
    ž: 'z',
    đ: 'dj',
    Č: 'c',
    Ć: 'c',
    Š: 's',
    Ž: 'z',
    Đ: 'dj',
};

/**
 * URL slug suggestion with Serbian Latin transliteration
 * (č, ć -> c, š -> s, ž -> z, đ -> dj). Other accents are stripped.
 */
export function slugify(value: string, maxLength = 120): string {
    const transliterated = value.replace(/[čćšžđČĆŠŽĐ]/g, (char) => SERBIAN[char] ?? char);

    return transliterated
        .normalize('NFKD')
        .replace(/[̀-ͯ]/g, '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, maxLength)
        .replace(/-+$/g, '');
}
