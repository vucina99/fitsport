<template>
    <ol class="fs-rows">
        <li
            v-for="(program, index) in programs"
            :id="anchors ? program.slug : undefined"
            :key="program.id"
            class="fs-row"
        >
            <span class="fs-row__index">{{ String(index + 1).padStart(2, '0') }}</span>
            <h3 class="fs-row__title">
                <Link v-if="linkToSchedule" :href="`${$url('schedule')}?program=${program.slug}`">{{
                    program.name
                }}</Link>
                <template v-else>{{ program.name }}</template>
                <span v-if="program.demo" class="fs-demo-badge ms-2">{{ $t('demo') }}</span>
            </h3>
            <!-- description is rich text sanitized on save (RichTextObserver); summary is plain text -->
            <div
                v-if="detailed && program.description"
                class="fs-row__text fs-row__text--rich"
                v-html="program.description"
            ></div>
            <p v-else class="fs-row__text">{{ program.summary }}</p>
            <div class="fs-row__meta">
                <span
                    v-if="program.intensity"
                    class="fs-meter"
                    role="img"
                    :aria-label="`${$t('trainings.intensity')}: ${$t(`trainings.intensity_levels.${program.intensity}`)}`"
                >
                    <i v-for="n in 3" :key="n" :class="{ 'is-on': n <= (program.intensity || 0) }"></i>
                </span>
                <span v-if="program.duration" class="fs-tag">{{
                    $t('schedule.minutes', { count: program.duration })
                }}</span>
            </div>
        </li>
    </ol>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import type { Program } from '@/types/content';

export default defineComponent({
    name: 'ProgramRows',
    components: { Link },
    props: {
        programs: { type: Array as PropType<Program[]>, required: true },
        detailed: { type: Boolean, default: false },
        anchors: { type: Boolean, default: false },
        linkToSchedule: { type: Boolean, default: true },
    },
});
</script>
