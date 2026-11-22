<template>
    <div>
        <PageHead
            :title="page.title"
            :lead="page.lead || ''"
            :kicker="$t('nav.trainings')"
            :crumbs="[{ label: page.title }]"
        />

        <section class="fs-section">
            <div class="container-xxl">
                <div v-if="page.body" class="fs-split fs-split--wide-text mb-5 pb-lg-4">
                    <div class="fs-prose" v-html="page.body"></div>
                    <ArtFrame variant="pulse" tone="teal" ratio="4 / 3" />
                </div>
                <ProgramRows v-if="types.length" :programs="types" detailed anchors />
                <p v-else class="fs-note">{{ $t('trainings.empty') }}</p>
            </div>
        </section>

        <section class="fs-section fs-section--deep fs-section--tight">
            <div class="container-xxl d-flex flex-wrap gap-4 align-items-center justify-content-between">
                <h2 class="h3 mb-0">{{ $t('home.upcoming_title') }}</h2>
                <div class="d-flex flex-wrap gap-3">
                    <Link :href="$url('schedule')" class="fs-btn">
                        {{ $t('home.upcoming_all') }}
                        <ArrowIcon />
                    </Link>
                    <Link :href="$url('pricing')" class="fs-btn fs-btn--ghost">{{ $t('home.pricing_all') }}</Link>
                </div>
            </div>
        </section>
    </div>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import ArtFrame from '@/components/public/ArtFrame.vue';
import PageHead from '@/components/public/PageHead.vue';
import ProgramRows from '@/components/public/ProgramRows.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { PagePayload, Program } from '@/types/content';

export default defineComponent({
    name: 'TrainingsPage',
    components: { Link, ArrowIcon, ArtFrame, PageHead, ProgramRows },
    layout: PublicLayout,
    props: {
        page: { type: Object as PropType<PagePayload>, required: true },
        types: { type: Array as PropType<Program[]>, default: () => [] },
    },
});
</script>
