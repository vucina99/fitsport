<template>
    <article class="fs-news">
        <ArtFrame
            :image="coverImage"
            :variant="variant"
            :tone="variant === 'pulse' ? 'teal' : 'dark'"
            ratio="16 / 10"
            brand
            sizes="(min-width: 1200px) 33vw, (min-width: 768px) 50vw, 100vw"
        />
        <div class="fs-news__meta">
            <time v-if="post.date" :datetime="post.date">{{ post.dateLabel }}</time>
            <span v-if="post.demo" class="fs-demo-badge">{{ $t('demo') }}</span>
        </div>
        <h3>
            <Link :href="post.href">{{ post.title }}</Link>
        </h3>
        <p v-if="post.excerpt">{{ post.excerpt }}</p>
    </article>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import ArtFrame, { type ArtImage } from './ArtFrame.vue';
import type { NewsItem } from '@/types/content';

export default defineComponent({
    name: 'NewsCard',
    components: { Link, ArtFrame },
    props: {
        post: { type: Object as PropType<NewsItem>, required: true },
        variant: { type: String as PropType<'track' | 'grid' | 'pulse' | 'lanes' | 'monogram'>, default: 'track' },
    },
    computed: {
        coverImage(): ArtImage | null {
            const cover = this.post.cover;
            return cover
                ? { src: cover.src, srcset: cover.srcset, alt: cover.alt, width: cover.width, height: cover.height }
                : null;
        },
    },
});
</script>
