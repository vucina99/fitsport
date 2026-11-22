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
                <div class="fs-corp">
                    <div class="fs-corp__art" aria-hidden="true">
                        <div class="fs-sticky">
                            <ArtFrame variant="lanes" tone="dark" ratio="3 / 4" cut />
                            <span class="fs-corp__mark">{{ $t('corporate.mark') }}</span>
                        </div>
                    </div>

                    <div class="fs-corp__body">
                        <div v-if="page.body" class="fs-prose" v-html="page.body"></div>
                        <EmptyState v-else :text="$t('content.pending')" variant="lanes" tone="dark" />

                        <div class="fs-corp__steps">
                            <h2 class="fs-corp__steps-title">{{ $t('corporate.steps_title') }}</h2>
                            <ol class="fs-steps">
                                <li v-for="(step, index) in steps" :key="index">
                                    <span class="fs-steps__num" aria-hidden="true">{{ pad(index + 1) }}</span>
                                    <p>{{ step }}</p>
                                </li>
                            </ol>
                            <Link :href="$url('contact')" class="fs-btn">
                                {{ $t('corporate.steps_cta') }}
                                <ArrowIcon />
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <CtaBand :title="$t('corporate.cta_title')" :text="$t('corporate.cta_text')" />
    </div>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import EmptyState from '@/components/content/EmptyState.vue';
import { pad } from '@/components/content/content-utils';
import ArtFrame from '@/components/public/ArtFrame.vue';
import CtaBand from '@/components/public/CtaBand.vue';
import PageHead from '@/components/public/PageHead.vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { PagePayload } from '@/types/content';

export default defineComponent({
    name: 'CorporatePage',
    components: { Link, ArrowIcon, ArtFrame, CtaBand, EmptyState, PageHead },
    layout: PublicLayout,
    props: {
        page: { type: Object as PropType<PagePayload>, required: true },
    },
    computed: {
        steps(): string[] {
            return [0, 1, 2].map((n) => this.$t(`corporate.steps.${n}`));
        },
    },
    methods: {
        pad,
    },
});
</script>
