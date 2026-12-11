<template>
    <ol class="fs-rows fs-rows--programs">
        <li v-for="program in programs" :id="anchors ? program.slug : undefined" :key="program.id" class="fs-row">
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
            <dl class="fs-row__meta">
                <div v-if="program.trainers && program.trainers.length">
                    <dt>{{ $t(program.trainers.length > 1 ? 'trainings.trainers' : 'trainings.trainer') }}</dt>
                    <dd>{{ program.trainers.join(', ') }}</dd>
                </div>
                <div v-if="program.duration">
                    <dt>{{ $t('trainings.duration') }}</dt>
                    <dd class="tabular">{{ $t('schedule.minutes', { count: program.duration }) }}</dd>
                </div>
                <div v-if="program.intensity">
                    <dt>{{ $t('trainings.intensity') }}</dt>
                    <dd>
                        <span class="fs-meter" aria-hidden="true">
                            <i v-for="n in 3" :key="n" :class="{ 'is-on': n <= (program.intensity || 0) }"></i>
                        </span>
                        {{ $t(`trainings.intensity_levels.${program.intensity}`) }}
                    </dd>
                </div>
            </dl>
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
