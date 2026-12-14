import { describe, expect, it } from 'vitest';
import News from '@/pages/public/News.vue';
import NewsShow from '@/pages/public/NewsShow.vue';
import type { NewsItem } from '@/types/content';
import { mountPage, pagePayload } from './helpers';

function post(id: number, overrides: Partial<NewsItem> = {}): NewsItem {
    return {
        id,
        title: `Vest ${id}`,
        excerpt: `Kratak opis ${id}`,
        href: `/novosti/vest-${id}`,
        date: '2026-11-20',
        dateLabel: '20. novembar 2026.',
        cover: null,
        demo: false,
        ...overrides,
    };
}

describe('News listing', () => {
    it('leads the first page with the newest story and lists the rest', () => {
        const wrapper = mountPage(News, {
            props: {
                page: pagePayload({ title: 'Novosti' }),
                posts: [post(1), post(2, { demo: true }), post(3)],
                pagination: { current: 1, last: 2, prev: null, next: '/novosti?page=2' },
            },
        });

        expect(wrapper.find('.fs-leadstory h2 a').attributes('href')).toBe('/novosti/vest-1');
        expect(wrapper.findAll('.fs-newsgrid .fs-news')).toHaveLength(2);
        expect(wrapper.find('[role="note"]').text()).toBe('news.demo_note');

        const pager = wrapper.find('nav.fs-pager');
        expect(pager.find('[aria-current="page"]').text()).toContain('pagination.status[current=1,last=2]');
        expect(pager.find('a[rel="next"]').attributes('href')).toBe('/novosti?page=2');
        expect(pager.find('a[rel="prev"]').exists()).toBe(false);
    });

    it('skips the lead story on later pages', () => {
        const wrapper = mountPage(News, {
            props: {
                page: pagePayload(),
                posts: [post(4), post(5)],
                pagination: { current: 2, last: 2, prev: '/novosti', next: null },
            },
        });

        expect(wrapper.find('.fs-leadstory').exists()).toBe(false);
        expect(wrapper.findAll('.fs-newsgrid .fs-news')).toHaveLength(2);
    });

    it('shows an empty state and no pager when there are no posts', () => {
        const wrapper = mountPage(News, { props: { page: pagePayload(), posts: [] } });

        expect(wrapper.text()).toContain('news.empty');
        expect(wrapper.find('nav.fs-pager').exists()).toBe(false);
        expect(wrapper.find('.fs-newsletter').exists()).toBe(true);
    });

    it('closes with the orange newsletter band, on every page of the list', () => {
        const first = mountPage(News, {
            props: { page: pagePayload(), posts: [post(1), post(2)] },
        });
        const band = first.element.lastElementChild;
        expect(band?.classList.contains('fs-newsletter')).toBe(true);
        expect(band?.classList.contains('fs-ctaband')).toBe(true);
        expect(first.findAll('.fs-ctaband')).toHaveLength(1);

        const later = mountPage(News, {
            props: {
                page: pagePayload(),
                posts: [post(4)],
                pagination: { current: 2, last: 2, prev: '/novosti', next: null },
            },
        });
        expect(later.find('.fs-newsletter').exists()).toBe(true);
    });
});

describe('News article', () => {
    it('renders the body with more notices and an all news link beside it', () => {
        const wrapper = mountPage(NewsShow, {
            props: {
                post: { ...post(7, { demo: true }), body: '<p>Prvi pasus</p><h2>Podnaslov</h2>' },
                more: [post(8), post(9), post(10), post(11), post(12)],
            },
        });

        // The hero only says "Pregled objave"; the post title is the single h1, above the text.
        expect(wrapper.findAll('h1')).toHaveLength(1);
        expect(wrapper.find('.fs-pagehead p.fs-pagehead__title').text()).toBe('news.kicker');
        expect(wrapper.find('.fs-noticepage__main h1').text()).toBe('Vest 7');
        // The short summary belongs to the lists, not to the post itself.
        expect(wrapper.text()).not.toContain('Kratak opis 7');
        expect(wrapper.find('.fs-noticepage__date .fs-demo-badge').exists()).toBe(true);
        expect(wrapper.find('time').attributes('datetime')).toBe('2026-11-20');
        expect(wrapper.find('.fs-prose h2').text()).toBe('Podnaslov');
        expect(wrapper.findAll('.fs-noticepage__more .fs-notice')).toHaveLength(5);
        expect(wrapper.find('.fs-noticepage__aside > a.fs-btn').attributes('href')).toBe('/news');
        // No photo, no picture: the post does not show a placeholder.
        expect(wrapper.find('.fs-noticepage__figure').exists()).toBe(false);
    });
});
