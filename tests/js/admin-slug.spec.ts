import { describe, expect, it } from 'vitest';
import { SLUG_PATTERN, slugify } from '@/components/admin/slug';

describe('slugify', () => {
    it('transliterates Serbian Latin letters', () => {
        expect(slugify('Čučnjevi, ćevapi, šetnja, žurka i Đorđe')).toBe('cucnjevi-cevapi-setnja-zurka-i-djordje');
    });

    it('produces slugs accepted by the server pattern', () => {
        for (const title of [
            '  Nova grupa: JOGA!  ',
            'Fit Sport -- Big Fashion',
            'Popust 20% za studente',
            'Été à Pančevo',
        ]) {
            const slug = slugify(title);
            expect(slug).toMatch(SLUG_PATTERN);
        }
        expect(slugify('Popust 20% za studente')).toBe('popust-20-za-studente');
    });

    it('returns an empty string for text without letters or digits and respects the max length', () => {
        expect(slugify('!!! ---')).toBe('');
        const long = slugify('reč '.repeat(80), 20);
        expect(long.length).toBeLessThanOrEqual(20);
        expect(long.endsWith('-')).toBe(false);
    });
});
