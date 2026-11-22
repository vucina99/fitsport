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
                <div v-if="page.body" class="fs-prose fs-gallery-intro" v-html="page.body"></div>

                <nav v-if="locations.length > 1" class="fs-gallery-filter" :aria-label="$t('gallery.filter')">
                    <ul class="fs-segmented">
                        <li>
                            <Link
                                :href="baseUrl"
                                :aria-current="selected === null ? 'true' : undefined"
                                preserve-scroll
                            >
                                {{ $t('gallery.all') }}
                            </Link>
                        </li>
                        <li v-for="location in locations" :key="location.id">
                            <Link
                                :href="locationUrl(location.slug)"
                                :aria-current="selected === location.slug ? 'true' : undefined"
                                preserve-scroll
                            >
                                {{ location.name }}
                                <span v-if="location.demo" class="fs-demo-badge">{{ $t('demo') }}</span>
                            </Link>
                        </li>
                    </ul>
                </nav>

                <p v-if="hasDemo" class="fs-note fs-content-note" role="note">{{ $t('gallery.demo_note') }}</p>

                <ul v-if="items.length" class="fs-gallery fs-gallery-wall">
                    <li v-for="(item, index) in items" :key="item.id" class="fs-gallery-wall__item">
                        <figure>
                            <button
                                type="button"
                                class="fs-gallery-wall__thumb"
                                aria-haspopup="dialog"
                                :aria-label="thumbLabel(item)"
                                @click="open(index, $event)"
                            >
                                <img
                                    :src="item.src"
                                    :srcset="item.srcset || undefined"
                                    :sizes="item.srcset ? sizesFor(index) : undefined"
                                    :alt="item.alt"
                                    :width="item.width || undefined"
                                    :height="item.height || undefined"
                                    :loading="index < 2 ? 'eager' : 'lazy'"
                                    decoding="async"
                                />
                                <span v-if="item.demo" class="fs-demo-badge fs-gallery-wall__badge">{{
                                    $t('demo')
                                }}</span>
                            </button>
                            <figcaption v-if="item.caption || item.credit" class="fs-gallery-wall__caption">
                                <span v-if="item.caption">{{ item.caption }}</span>
                                <small v-if="item.credit">{{ $t('gallery.credit', { name: item.credit }) }}</small>
                            </figcaption>
                        </figure>
                    </li>
                </ul>
                <EmptyState v-else :text="$t('gallery.empty')" variant="lanes" tone="teal">
                    <Link :href="$url('locations')" class="fs-link-arrow">
                        {{ $t('nav.locations') }}
                        <ArrowIcon class-name="" />
                    </Link>
                </EmptyState>

                <ContentPagination :pagination="pagination" />
            </div>
        </section>

        <GalleryLightbox
            v-if="activeIndex !== null"
            :items="items"
            :index="activeIndex"
            @close="close"
            @change="activeIndex = $event"
        />
    </div>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import ContentPagination from '@/components/content/ContentPagination.vue';
import EmptyState from '@/components/content/EmptyState.vue';
import GalleryLightbox from '@/components/content/GalleryLightbox.vue';
import PageHead from '@/components/public/PageHead.vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { LocationOption, MediaItem, PagePayload, Pagination } from '@/types/content';

export default defineComponent({
    name: 'GalleryPage',
    components: { Link, ArrowIcon, ContentPagination, EmptyState, GalleryLightbox, PageHead },
    layout: PublicLayout,
    props: {
        page: { type: Object as PropType<PagePayload>, required: true },
        locations: { type: Array as PropType<LocationOption[]>, default: () => [] },
        selected: { type: String as PropType<string | null>, default: null },
        items: { type: Array as PropType<MediaItem[]>, default: () => [] },
        pagination: {
            type: Object as PropType<Pagination>,
            default: () => ({ current: 1, last: 1, prev: null, next: null }),
        },
    },
    data() {
        return {
            activeIndex: null as number | null,
            trigger: null as HTMLElement | null,
        };
    },
    computed: {
        baseUrl(): string {
            return this.$url('gallery');
        },
        hasDemo(): boolean {
            return this.items.some((item) => item.demo);
        },
    },
    watch: {
        // A filter or page change replaces the items: close a viewer that points at stale data.
        items(): void {
            this.activeIndex = null;
            this.trigger = null;
        },
    },
    methods: {
        locationUrl(slug: string): string {
            return `${this.baseUrl}?location=${encodeURIComponent(slug)}`;
        },
        /** The first of every five tiles spans two columns on desktop (see .fs-gallery). */
        sizesFor(index: number): string {
            return index % 5 === 0 ? '(min-width: 992px) 50vw, 50vw' : '(min-width: 992px) 25vw, 50vw';
        },
        thumbLabel(item: MediaItem): string {
            return item.alt ? `${this.$t('gallery.open')}: ${item.alt}` : this.$t('gallery.open');
        },
        open(index: number, event?: Event): void {
            const target = event?.currentTarget;
            this.trigger = target instanceof HTMLElement ? target : (document.activeElement as HTMLElement | null);
            this.activeIndex = index;
        },
        close(): void {
            const trigger = this.trigger;
            this.activeIndex = null;
            this.trigger = null;
            this.$nextTick(() => trigger?.focus());
        },
    },
});
</script>
