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
                <div class="fs-reading">
                    <div class="fs-reading__main">
                        <div v-if="page.body" class="fs-prose fs-prose--zones" v-html="page.body"></div>
                        <EmptyState v-else :text="$t('content.pending')" variant="grid" tone="ink" />
                    </div>
                    <aside class="fs-reading__aside">
                        <div class="fs-sticky">
                            <div class="fs-reading__art" aria-hidden="true">
                                <ArtFrame variant="grid" tone="ink" ratio="5 / 4" />
                            </div>
                            <AsideCta
                                :title="$t('equipment.aside_title')"
                                :text="$t('equipment.aside_text')"
                                :actions="[
                                    { label: $t('equipment.aside_cta'), href: $url('contact') },
                                    { label: $t('home.cta_pricing'), href: $url('pricing') },
                                ]"
                            />
                        </div>
                    </aside>
                </div>
            </div>
        </section>

        <section class="fs-section fs-section--paper fs-section--tight">
            <div class="container-xxl">
                <div class="fs-crosslinks">
                    <h2 class="fs-crosslinks__title">{{ $t('equipment.next_title') }}</h2>
                    <ul class="fs-crosslinks__list">
                        <li v-for="link in crossLinks" :key="link.key">
                            <Link :href="link.href">
                                <span class="fs-crosslinks__label">{{ link.label }}</span>
                                <span class="fs-crosslinks__desc">{{ link.desc }}</span>
                                <ArrowIcon class-name="fs-crosslinks__arrow" />
                            </Link>
                        </li>
                    </ul>
                </div>
            </div>
        </section>
    </div>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AsideCta from '@/components/content/AsideCta.vue';
import EmptyState from '@/components/content/EmptyState.vue';
import ArtFrame from '@/components/public/ArtFrame.vue';
import PageHead from '@/components/public/PageHead.vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { PagePayload } from '@/types/content';

/** Equipment page. Each h2 in the page body is styled as a numbered training zone. */
export default defineComponent({
    name: 'EquipmentPage',
    components: { Link, ArrowIcon, ArtFrame, AsideCta, EmptyState, PageHead },
    layout: PublicLayout,
    props: {
        page: { type: Object as PropType<PagePayload>, required: true },
    },
    computed: {
        crossLinks(): { key: string; label: string; desc: string; href: string }[] {
            return ['trainings', 'schedule', 'gallery'].map((key) => ({
                key,
                label: this.$t(`nav.${key}`),
                desc: this.$t(`nav_desc.${key}`),
                href: this.$url(key),
            }));
        },
    },
});
</script>
