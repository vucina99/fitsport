<template>
    <ul class="fs-progs">
        <li
            v-for="(program, index) in programs"
            :id="anchors ? program.slug : undefined"
            :key="program.id"
            class="fs-prog"
            :class="{ 'fs-prog--lead': index === 0 }"
        >
            <div class="fs-prog__top">
                <span class="fs-prog__icon" aria-hidden="true">
                    <FaIcon :icon="iconFor(program.slug)" />
                </span>
                <span v-if="program.duration" class="fs-prog__time tabular">{{
                    $t('schedule.minutes', { count: program.duration })
                }}</span>
            </div>
            <h3 class="fs-prog__name">
                <Link :href="`${$url('schedule')}?program=${program.slug}`" class="fs-prog__link">{{
                    program.name
                }}</Link>
                <span v-if="program.demo" class="fs-demo-badge ms-2">{{ $t('demo') }}</span>
            </h3>
            <!-- description is rich text sanitized on save (RichTextObserver); summary is plain text -->
            <div
                v-if="detailed && program.description"
                class="fs-prog__text fs-prog__text--rich"
                v-html="program.description"
            ></div>
            <p v-else-if="program.summary" class="fs-prog__text">{{ program.summary }}</p>
            <div class="fs-prog__foot">
                <span v-if="program.intensity" class="fs-prog__level">
                    <span
                        class="fs-meter"
                        role="img"
                        :aria-label="`${$t('trainings.intensity')}: ${$t(`trainings.intensity_levels.${program.intensity}`)}`"
                    >
                        <i v-for="n in 3" :key="n" :class="{ 'is-on': n <= (program.intensity || 0) }"></i>
                    </span>
                    <span aria-hidden="true">{{ $t(`trainings.intensity_levels.${program.intensity}`) }}</span>
                </span>
                <span class="fs-prog__more" aria-hidden="true">
                    {{ $t('trainings.see_schedule') }}
                    <ArrowIcon class-name="" />
                </span>
            </div>
        </li>
    </ul>
</template>

<script lang="ts">
import type { IconDefinition } from '@fortawesome/free-solid-svg-icons';
import {
    faBolt,
    faDumbbell,
    faFire,
    faHandFist,
    faHeartPulse,
    faMedal,
    faMusic,
    faPeopleGroup,
    faPersonRunning,
    faPersonWalking,
    faShieldHalved,
    faSpa,
    faStopwatch,
    faUserCheck,
} from '@fortawesome/free-solid-svg-icons';
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import FaIcon from '@/components/ui/FaIcon.vue';
import type { Program } from '@/types/content';

/** One icon per known program; anything new in programmes.php falls back to the dumbbell. */
const ICONS: Record<string, IconDefinition> = {
    teretana: faDumbbell,
    hiit: faBolt,
    'tae-bo': faHandFist,
    zumba: faMusic,
    'hatha-yoga': faSpa,
    'workout-yoga': faPersonWalking,
    'personalni-trening': faUserCheck,
    'funkcionalni-trening': faPersonRunning,
    mobilnost: faPersonWalking,
    'kondicioni-trening': faHeartPulse,
    'kick-box': faMedal,
    'cardio-kick-box': faFire,
    box: faHandFist,
    mma: faShieldHalved,
    'total-body-workout': faPeopleGroup,
    'boot-camp': faStopwatch,
};

/** Home page programme cards: the whole card opens the timetable filtered to that programme. */
export default defineComponent({
    name: 'ProgramGrid',
    components: { Link, ArrowIcon, FaIcon },
    props: {
        programs: { type: Array as PropType<Program[]>, required: true },
        /** Full description instead of the one-line summary (trainings page). */
        detailed: { type: Boolean, default: false },
        /** Give each card the programme slug as id, so /treninzi#hiit lands on it. */
        anchors: { type: Boolean, default: false },
    },
    methods: {
        iconFor(slug: string): IconDefinition {
            return ICONS[slug] ?? faDumbbell;
        },
    },
});
</script>
