<template>
    <div>
        <PageHead
            class="fs-pagehead--article"
            :title="post.title"
            :lead="post.excerpt || ''"
            :demo="post.demo"
            :crumbs="[{ label: $t('nav.news'), href: $url('news') }, { label: post.title }]"
        >
            <p v-if="post.date" class="fs-articlehead__date">
                <time :datetime="post.date">{{ $t('news.published', { date: post.dateLabel || post.date }) }}</time>
            </p>
        </PageHead>

        <article class="fs-articlepage">
            <div class="container-xxl">
                <div v-if="cover" class="fs-articlepage__cover">
                    <ArtFrame
                        :image="cover"
                        variant="pulse"
                        tone="teal"
                        ratio="21 / 9"
                        cut
                        eager
                        sizes="(min-width: 1400px) 1320px, 100vw"
                    />
                    <p v-if="post.cover && (post.cover.caption || post.cover.credit)" class="fs-articlepage__credit">
                        <span v-if="post.cover.caption">{{ post.cover.caption }}</span>
                        <span v-if="post.cover.credit">{{ $t('gallery.credit', { name: post.cover.credit }) }}</span>
                    </p>
                </div>

                <div class="fs-articlepage__grid">
                    <aside class="fs-articlepage__aside">
                        <Link :href="$url('news')" class="fs-link-arrow">
                            <ArrowIcon direction="left" class-name="" />
                            {{ $t('news.back') }}
                        </Link>
                    </aside>
                    <div v-if="post.body" class="fs-prose fs-articlepage__body" v-html="post.body"></div>
                </div>
            </div>
        </article>

        <section
            v-if="more.length"
            class="fs-section fs-section--paper fs-section--tight"
            aria-labelledby="news-more-title"
        >
            <div class="container-xxl">
                <div class="fs-morenews">
                    <h2 id="news-more-title" class="fs-morenews__title">{{ $t('news.more') }}</h2>
                    <ol class="fs-morenews__list">
                        <li v-for="item in more" :key="item.id" class="fs-morenews__item">
                            <time v-if="item.date" :datetime="item.date">{{ item.dateLabel }}</time>
                            <h3 class="fs-morenews__name">
                                <Link :href="item.href">{{ item.title }}</Link>
                                <span v-if="item.demo" class="fs-demo-badge ms-2">{{ $t('demo') }}</span>
                            </h3>
                            <ArrowIcon class-name="fs-morenews__arrow" />
                        </li>
                    </ol>
                </div>
            </div>
        </section>
    </div>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import ArtFrame, { type ArtImage } from '@/components/public/ArtFrame.vue';
import PageHead from '@/components/public/PageHead.vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { NewsItem } from '@/types/content';

/** Single news story. The body arrives sanitized by the server (symfony/html-sanitizer). */
export default defineComponent({
    name: 'NewsShowPage',
    components: { Link, ArrowIcon, ArtFrame, PageHead },
    layout: PublicLayout,
    props: {
        post: { type: Object as PropType<NewsItem>, required: true },
        more: { type: Array as PropType<NewsItem[]>, default: () => [] },
    },
    computed: {
        cover(): ArtImage | null {
            const cover = this.post.cover;
            return cover
                ? {
                      src: cover.large || cover.src,
                      srcset: cover.srcset,
                      alt: cover.alt,
                      width: cover.width,
                      height: cover.height,
                  }
                : null;
        },
    },
});
</script>
