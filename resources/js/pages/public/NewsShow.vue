<template>
    <div>
        <PageHead
            class="fs-pagehead--content"
            :title="$t('news.kicker')"
            heading-tag="p"
            :crumbs="[{ label: $t('nav.news'), href: $url('news') }, { label: post.title }]"
        />

        <section class="fs-section fs-section--tight">
            <div class="container-xxl">
                <div class="fs-noticepage">
                    <article class="fs-noticepage__main">
                        <header class="fs-noticepage__head">
                            <p v-if="post.date" class="fs-noticepage__date">
                                <time :datetime="post.date">{{
                                    $t('news.published', { date: post.dateLabel || post.date })
                                }}</time>
                                <span v-if="post.demo" class="fs-demo-badge ms-2">{{ $t('demo') }}</span>
                            </p>
                            <h1 class="fs-noticepage__title">{{ post.title }}</h1>
                            <p v-if="post.excerpt" class="fs-noticepage__lead">{{ post.excerpt }}</p>
                        </header>
                        <figure v-if="post.cover" class="fs-noticepage__figure">
                            <NewsThumb :cover="post.cover" sizes="(min-width: 992px) 60vw, 100vw" eager />
                        </figure>
                        <div v-if="post.body" class="fs-prose fs-noticepage__body" v-html="post.body"></div>
                        <Link :href="$url('news')" class="fs-link-arrow mt-4">
                            <ArrowIcon direction="left" class-name="" />
                            {{ $t('news.back') }}
                        </Link>
                    </article>

                    <aside class="fs-noticepage__aside" aria-labelledby="news-more-title">
                        <h2 id="news-more-title" class="fs-noticepage__asidetitle">{{ $t('news.more') }}</h2>
                        <ol v-if="more.length" class="fs-noticepage__more">
                            <li v-for="item in more" :key="item.id">
                                <NewsNotice :post="item" />
                            </li>
                        </ol>
                        <Link :href="$url('news')" class="fs-btn fs-btn--dark w-100 mt-4">
                            {{ $t('home.news_all') }}
                            <ArrowIcon />
                        </Link>
                    </aside>
                </div>
            </div>
        </section>
    </div>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import NewsNotice from '@/components/public/NewsNotice.vue';
import NewsThumb from '@/components/public/NewsThumb.vue';
import PageHead from '@/components/public/PageHead.vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { NewsItem } from '@/types/content';

/** Single news story. The body arrives sanitized by the server (symfony/html-sanitizer). */
export default defineComponent({
    name: 'NewsShowPage',
    components: { Link, ArrowIcon, NewsNotice, NewsThumb, PageHead },
    layout: PublicLayout,
    props: {
        post: { type: Object as PropType<NewsItem>, required: true },
        more: { type: Array as PropType<NewsItem[]>, default: () => [] },
    },
});
</script>
