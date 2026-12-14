<template>
    <div>
        <PageHead
            class="fs-pagehead--content"
            :title="page.title"
            :lead="page.lead || ''"
            :crumbs="[{ label: page.title }]"
        />

        <section class="fs-section fs-section--tight">
            <div class="container-xxl">
                <p v-if="hasDemo" class="fs-note fs-content-note" role="note">{{ $t('news.demo_note') }}</p>

                <template v-if="posts.length">
                    <article v-if="leadPost" class="fs-leadstory">
                        <div class="fs-leadstory__art">
                            <ArtFrame
                                :image="coverOf(leadPost)"
                                variant="track"
                                tone="dark"
                                ratio="4 / 3"
                                brand
                                cut
                                eager
                                sizes="(min-width: 992px) 58vw, 100vw"
                            />
                        </div>
                        <div class="fs-leadstory__body">
                            <div class="fs-news__meta">
                                <time v-if="leadPost.date" :datetime="leadPost.date">{{ leadPost.dateLabel }}</time>
                                <span v-if="leadPost.demo" class="fs-demo-badge">{{ $t('demo') }}</span>
                            </div>
                            <h2 class="fs-leadstory__title">
                                <Link :href="leadPost.href">{{ leadPost.title }}</Link>
                            </h2>
                            <p v-if="leadPost.excerpt" class="fs-leadstory__excerpt">{{ leadPost.excerpt }}</p>
                            <span class="fs-link-arrow fs-leadstory__more" aria-hidden="true">
                                {{ $t('read_more') }}
                                <ArrowIcon class-name="" />
                            </span>
                        </div>
                    </article>

                    <section v-if="restPosts.length" class="fs-newsrest" aria-labelledby="news-list-title">
                        <h2 id="news-list-title" class="fs-newsrest__title">
                            {{ leadPost ? $t('news.earlier') : $t('news.all_posts') }}
                        </h2>
                        <div class="fs-newsgrid" :class="{ 'fs-newsgrid--pair': restPosts.length === 2 }">
                            <NewsCard
                                v-for="(post, index) in restPosts"
                                :key="post.id"
                                :post="post"
                                :variant="variants[index % variants.length]"
                            />
                        </div>
                    </section>
                </template>
                <EmptyState v-else :text="$t('news.empty')" variant="pulse" tone="teal" />

                <ContentPagination :pagination="pagination" />
            </div>
        </section>

        <NewsletterBand />
    </div>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import ContentPagination from '@/components/content/ContentPagination.vue';
import EmptyState from '@/components/content/EmptyState.vue';
import ArtFrame, { type ArtImage } from '@/components/public/ArtFrame.vue';
import NewsCard from '@/components/public/NewsCard.vue';
import NewsletterBand from '@/components/public/NewsletterBand.vue';
import PageHead from '@/components/public/PageHead.vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { NewsItem, PagePayload, Pagination } from '@/types/content';

export default defineComponent({
    name: 'NewsPage',
    components: { Link, ArrowIcon, ArtFrame, ContentPagination, EmptyState, NewsCard, NewsletterBand, PageHead },
    layout: PublicLayout,
    props: {
        page: { type: Object as PropType<PagePayload>, required: true },
        posts: { type: Array as PropType<NewsItem[]>, default: () => [] },
        pagination: {
            type: Object as PropType<Pagination>,
            default: () => ({ current: 1, last: 1, prev: null, next: null }),
        },
    },
    data() {
        return {
            variants: ['grid', 'pulse', 'lanes'] as const,
        };
    },
    computed: {
        /** The newest story leads the first page; later pages are a plain grid. */
        leadPost(): NewsItem | null {
            return this.pagination.current === 1 ? (this.posts[0] ?? null) : null;
        },
        restPosts(): NewsItem[] {
            return this.leadPost ? this.posts.slice(1) : this.posts;
        },
        hasDemo(): boolean {
            return this.posts.some((post) => post.demo);
        },
    },
    methods: {
        coverOf(post: NewsItem): ArtImage | null {
            const cover = post.cover;
            return cover
                ? { src: cover.src, srcset: cover.srcset, alt: cover.alt, width: cover.width, height: cover.height }
                : null;
        },
    },
});
</script>
