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

                <ol v-if="posts.length" class="fs-noticelist">
                    <li v-for="post in posts" :key="post.id">
                        <NewsCard :post="post" layout="row" />
                    </li>
                </ol>
                <EmptyState v-else :text="$t('news.empty')" variant="pulse" tone="teal" />

                <ContentPagination :pagination="pagination" />
            </div>
        </section>
    </div>
</template>

<script lang="ts">
import { defineComponent, type PropType } from 'vue';
import ContentPagination from '@/components/content/ContentPagination.vue';
import EmptyState from '@/components/content/EmptyState.vue';
import NewsCard from '@/components/public/NewsCard.vue';
import PageHead from '@/components/public/PageHead.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { NewsItem, PagePayload, Pagination } from '@/types/content';

export default defineComponent({
    name: 'NewsPage',
    components: { ContentPagination, EmptyState, NewsCard, PageHead },
    layout: PublicLayout,
    props: {
        page: { type: Object as PropType<PagePayload>, required: true },
        posts: { type: Array as PropType<NewsItem[]>, default: () => [] },
        pagination: {
            type: Object as PropType<Pagination>,
            default: () => ({ current: 1, last: 1, prev: null, next: null }),
        },
    },
    computed: {
        hasDemo(): boolean {
            return this.posts.some((post) => post.demo);
        },
    },
});
</script>
