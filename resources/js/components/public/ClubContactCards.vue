<template>
    <div class="fs-clubcards">
        <div v-if="location.address" class="fs-way">
            <span class="fs-way__icon" aria-hidden="true"><FaIcon :icon="icons.pin" /></span>
            <span>
                <small>{{ $t('locations.address') }}</small>
                <strong>{{ location.address }}</strong>
                <a
                    v-if="location.mapUrl"
                    :href="location.mapUrl"
                    class="fs-clubcards__link"
                    rel="noopener"
                    target="_blank"
                >
                    {{ $t('locations.open_maps') }}
                </a>
            </span>
        </div>

        <a v-if="location.phone && location.phoneHref" :href="location.phoneHref" class="fs-way">
            <span class="fs-way__icon" aria-hidden="true"><FaIcon :icon="icons.phone" /></span>
            <span>
                <small>{{ $t('locations.phone') }}</small>
                <strong class="tabular">{{ location.phone }}</strong>
            </span>
            <ArrowIcon class-name="fs-way__arrow" />
        </a>

        <div v-if="hoursLine" class="fs-way">
            <span class="fs-way__icon" aria-hidden="true"><FaIcon :icon="icons.clock" /></span>
            <span>
                <small>
                    {{ $t('locations.hours') }}
                    <template v-if="site?.sharedHours"> · {{ $t('footer.hours_all') }}</template>
                </small>
                <strong class="tabular">{{ hoursLine }}</strong>
                <span v-if="openNow !== null" class="fs-clubcards__status" :class="{ 'is-open': openNow }">
                    <span class="fs-clubcards__dot" aria-hidden="true"></span>
                    {{ openNow ? $t('locations.open_now') : $t('locations.closed_now') }}
                </span>
            </span>
        </div>

        <a v-if="location.email" :href="`mailto:${location.email}`" class="fs-way">
            <span class="fs-way__icon" aria-hidden="true"><FaIcon :icon="icons.mail" /></span>
            <span>
                <small>{{ $t('locations.email') }}</small>
                <strong>{{ location.email }}</strong>
            </span>
            <ArrowIcon class-name="fs-way__arrow" />
        </a>

        <div v-if="hasSocials" class="fs-way fs-way--social">
            <span class="fs-way__icon" aria-hidden="true"><FaIcon :icon="icons.share" /></span>
            <span>
                <small>{{ $t('footer.follow') }}</small>
                <SocialLinks variant="light" />
            </span>
        </div>
    </div>
</template>

<script lang="ts">
import { faClock, faEnvelope } from '@fortawesome/free-regular-svg-icons';
import { faLocationDot, faPhone, faShareNodes } from '@fortawesome/free-solid-svg-icons';
import { defineComponent, type PropType } from 'vue';
import SocialLinks from '@/components/public/SocialLinks.vue';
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

/** Address, phone, hours, email and social profiles of one club, styled like the contact page. */
export default defineComponent({
    name: 'ClubContactCards',
    components: { ArrowIcon, FaIcon, SocialLinks },
    props: {
        location: { type: Object as PropType<LocationDetail>, required: true },
    },
    data() {
        return {
            icons: { pin: faLocationDot, phone: faPhone, clock: faClock, mail: faEnvelope, share: faShareNodes },
            openNow: null as boolean | null,
        };
    },
    computed: {
        site(): SiteInfo | undefined {
            return this.$page.props.site;
        },
        hasSocials(): boolean {
            return (this.site?.socials ?? []).length > 0;
        },
        /** One range when every day is the same, otherwise the summary line from the server. */
        hoursLine(): string | null {
            const [first] = this.location.hours;
            const same =
                this.location.hours.length === 7 &&
                !!first &&
                this.location.hours.every(
                    (row: HourRow) => !row.closed && row.opens === first.opens && row.closes === first.closes,
                );
            if (same && first) {
                return `${this.$t('locations.every_day')} ${first.opens}-${first.closes}`;
            }
            return this.location.hoursSummary;
        },
    },
    mounted() {
        const today = this.location.hours.find((row: HourRow) => row.today);
        if (today?.closed) {
            this.openNow = false;
        } else if (today?.opens && today.closes) {
            const now = belgradeTime();
            this.openNow = now >= today.opens && now < today.closes;
        }
    },
});
</script>
