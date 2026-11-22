<template>
    <section class="fs-section fs-section--dark fs-visit" aria-labelledby="visit-title">
        <div class="container-xxl">
            <h2 id="visit-title" class="fs-visit__title">{{ $t('locations.visit_title') }}</h2>
            <div class="fs-visit__grid">
                <article class="fs-visit__card">
                    <span class="fs-visit__icon" aria-hidden="true"><FaIcon :icon="icons.clock" /></span>
                    <h3>{{ $t('locations.hours') }}</h3>
                    <template v-if="sameEveryDay">
                        <p class="fs-visit__big tabular">{{ range }}</p>
                        <p class="fs-visit__sub">
                            {{ $t('locations.every_day_weekend') }}
                            <template v-if="site?.sharedHours"> · {{ $t('footer.hours_all') }}</template>
                        </p>
                    </template>
                    <HoursTable v-else-if="location.hours.length" :hours="location.hours" />
                    <p v-if="openNow !== null" class="fs-visit__status" :class="{ 'is-open': openNow }">
                        <span class="fs-visit__dot" aria-hidden="true"></span>
                        {{ openNow ? $t('locations.open_now') : $t('locations.closed_now') }}
                    </p>
                </article>

                <article class="fs-visit__card">
                    <span class="fs-visit__icon" aria-hidden="true"><FaIcon :icon="icons.pin" /></span>
                    <h3>{{ $t('locations.directions') }}</h3>
                    <p v-if="location.address" class="fs-visit__text">{{ location.address }}</p>
                    <a
                        v-if="location.mapUrl"
                        :href="location.mapUrl"
                        class="fs-visit__link"
                        rel="noopener"
                        target="_blank"
                    >
                        {{ $t('locations.open_maps') }}
                        <ArrowIcon class-name="" />
                    </a>
                    <p v-else class="fs-visit__sub">{{ $t('locations.map_pending') }}</p>
                </article>

                <article v-if="location.phone || location.email" class="fs-visit__card">
                    <span class="fs-visit__icon" aria-hidden="true"><FaIcon :icon="icons.phone" /></span>
                    <h3>{{ $t('locations.section_contact') }}</h3>
                    <p v-if="location.phone" class="fs-visit__big fs-visit__big--phone tabular">
                        <a v-if="location.phoneHref" :href="location.phoneHref">{{ location.phone }}</a>
                        <template v-else>{{ location.phone }}</template>
                    </p>
                    <a v-if="location.email" :href="`mailto:${location.email}`" class="fs-visit__link">
                        {{ location.email }}
                    </a>
                </article>
            </div>
        </div>
    </section>
</template>

<script lang="ts">
import { faClock } from '@fortawesome/free-regular-svg-icons';
import { faLocationDot, faPhone } from '@fortawesome/free-solid-svg-icons';
import { defineComponent, type PropType } from 'vue';
import HoursTable from '@/components/public/HoursTable.vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import FaIcon from '@/components/ui/FaIcon.vue';
import type { HourRow, LocationDetail } from '@/types/content';
import type { SiteInfo } from '@/types/models';

/** Current "HH:MM" in Pančevo (browser only, so SSR and hydration stay identical). */
function belgradeTime(): string {
    return new Intl.DateTimeFormat('en-GB', {
        timeZone: 'Europe/Belgrade',
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    }).format(new Date());
}

/**
 * Hours, directions and contact for one club. When every day has the same hours they are
 * shown once as a range instead of a seven row table.
 */
export default defineComponent({
    name: 'VisitBand',
    components: { ArrowIcon, FaIcon, HoursTable },
    props: {
        location: { type: Object as PropType<LocationDetail>, required: true },
    },
    data() {
        return {
            icons: { clock: faClock, pin: faLocationDot, phone: faPhone },
            openNow: null as boolean | null,
        };
    },
    computed: {
        site(): SiteInfo | undefined {
            return this.$page.props.site;
        },
        sameEveryDay(): boolean {
            const [first] = this.location.hours;
            return (
                this.location.hours.length === 7 &&
                !!first &&
                this.location.hours.every(
                    (row: HourRow) => !row.closed && row.opens === first.opens && row.closes === first.closes,
                )
            );
        },
        range(): string {
            const [first] = this.location.hours;
            return first ? `${first.opens}-${first.closes}` : '';
        },
    },
    mounted() {
        const today = this.location.hours.find((row: HourRow) => row.today);
        if (today && !today.closed && today.opens && today.closes) {
            const now = belgradeTime();
            this.openNow = now >= today.opens && now < today.closes;
        } else if (today?.closed) {
            this.openNow = false;
        }
    },
});
</script>
