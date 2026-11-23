<template>
    <article class="fs-notice" :class="`fs-notice--${layout}`">
        <NewsThumb :cover="post.cover" :sizes="layout === 'row' ? '(min-width: 768px) 200px, 96px' : '96px'" />
        <div class="fs-notice__body">
            <div class="fs-notice__meta">
                <time v-if="post.date" :datetime="post.date">{{ post.dateLabel }}</time>
                <span v-if="post.demo" class="fs-demo-badge">{{ $t('demo') }}</span>
            </div>
            <h3 class="fs-notice__title">
                <Link :href="post.href">{{ post.title }}</Link>
            </h3>
            <p v-if="post.excerpt" class="fs-notice__excerpt">{{ post.excerpt }}</p>
            <span v-if="layout === 'row'" class="fs-link-arrow fs-notice__more" aria-hidden="true">
                {{ $t('read_more') }}
                <ArrowIcon class-name="" />
            </span>
        </div>
    </article>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import NewsThumb from './NewsThumb.vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import type { NewsItem } from '@/types/content';

/** A notice: small picture, date, title and summary. The whole card opens the post. */
export default defineComponent({
    name: 'NewsNotice',
    components: { Link, ArrowIcon, NewsThumb },
    props: {
        post: { type: Object as PropType<NewsItem>, required: true },
        /** "card" for the home page grid, "row" for the full list. */
        layout: { type: String as PropType<'card' | 'row'>, default: 'card' },
    },
});
</script>
