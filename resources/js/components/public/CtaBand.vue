<template>
    <section class="fs-ctaband" aria-labelledby="cta-title">
        <span class="fs-ctaband__mark" aria-hidden="true"></span>
        <div class="container-xxl">
            <div class="fs-ctaband__grid">
                <div class="fs-ctaband__main">
                    <h2 id="cta-title">{{ title || $t('home.cta_title') }}</h2>
                    <p>{{ text || $t('home.cta_text') }}</p>
                    <div class="fs-ctaband__actions">
                        <Link :href="$url('contact')" class="fs-btn fs-btn--dark">
                            {{ $t('home.cta_button') }}
                            <ArrowIcon />
                        </Link>
                        <Link :href="$url('locations')" class="fs-btn fs-ctaband__ghost">{{
                            $t('locations.all_clubs')
                        }}</Link>
                    </div>
                </div>
                <ul class="fs-ctaband__facts">
                    <li v-if="clubCount">
                        <strong class="tabular">{{ clubCount }}</strong>
                        <span>{{ clubsLabel }}</span>
                    </li>
                    <li v-if="hoursRange">
                        <strong class="tabular">{{ hoursRange }}</strong>
                        <span>{{ $t('cta.every_day') }}</span>
                    </li>
                    <li>
                        <strong>{{ $t('cta.trial_title') }}</strong>
                        <span>{{ $t('cta.trial_text') }}</span>
                    </li>
                </ul>
            </div>
        </div>
    </section>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent } from 'vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import type { SiteInfo } from '@/types/models';

/** Closing call to action before the footer: one orange band in the colours of the logo's S. */
export default defineComponent({
    name: 'CtaBand',
    components: { Link, ArrowIcon },
    props: {
        title: { type: String, default: '' },
        text: { type: String, default: '' },
    },
    computed: {
        site(): SiteInfo | undefined {
            return this.$page.props.site;
        },
        clubCount(): number {
            return this.site?.locations?.length ?? 0;
        },
        /** Serbian has three plural forms (1 klub, 2-4 kluba, 5+ klubova). */
        clubsLabel(): string {
            const n = this.clubCount;
            const mod10 = n % 10;
            const mod100 = n % 100;
            if (mod10 === 1 && mod100 !== 11) return this.$t('cta.clubs_one');
            if (mod10 >= 2 && mod10 <= 4 && (mod100 < 12 || mod100 > 14)) return this.$t('cta.clubs_few');
            return this.$t('cta.clubs_many');
        },
        /** "06:00-23:00" from the shared hours line, shown only when every club keeps the same hours. */
        hoursRange(): string | null {
            const match = this.site?.sharedHours?.match(/(\d{1,2}:\d{2})\s*-\s*(\d{1,2}:\d{2})/);
            return match ? `${match[1]}-${match[2]}` : null;
        },
    },
});
</script>
