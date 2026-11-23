<template>
    <div>
        <PageHead
            :title="page.title"
            :lead="page.lead || ''"
            :kicker="$t('nav.trainings')"
            :crumbs="[{ label: page.title }]"
        />

        <section class="fs-section fs-section--paper">
            <div class="container-xxl">
                <div v-if="page.body" class="fs-prose fs-trainings__intro" v-html="page.body"></div>
                <ProgramGrid v-if="types.length" :programs="types" detailed anchors />
                <p v-else class="fs-note">{{ $t('trainings.empty') }}</p>
            </div>
        </section>

        <CtaBand
            :title="$t('home.upcoming_title')"
            :text="$t('trainings.cta_text')"
            :action-label="$t('home.upcoming_all')"
            :action-href="$url('schedule')"
            :secondary-label="$t('home.pricing_all')"
            :secondary-href="$url('pricing')"
        />
    </div>
</template>

<script lang="ts">
import { defineComponent, type PropType } from 'vue';
import PageHead from '@/components/public/PageHead.vue';
import CtaBand from '@/components/public/CtaBand.vue';
import ProgramGrid from '@/components/public/ProgramGrid.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { PagePayload, Program } from '@/types/content';

export default defineComponent({
    name: 'TrainingsPage',
    components: { CtaBand, PageHead, ProgramGrid },
    layout: PublicLayout,
    props: {
        page: { type: Object as PropType<PagePayload>, required: true },
        types: { type: Array as PropType<Program[]>, default: () => [] },
    },
});
</script>
