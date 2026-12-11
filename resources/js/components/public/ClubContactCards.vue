<template>
    <div>
        <div class="fs-clubcards">
            <a
                v-if="location.address && location.mapsHref"
                :href="location.mapsHref"
                class="fs-way"
                target="_blank"
                rel="noopener"
                data-maps
            >
                <span class="fs-way__icon" aria-hidden="true"><FaIcon :icon="icons.pin" /></span>
                <span>
                    <small>{{ $t('locations.address') }}</small>
                    <strong>{{ location.address }}</strong>
                    <span class="fs-clubcards__link">{{ $t('locations.open_maps') }}</span>
                    <span class="visually-hidden">, {{ $t('locations.maps_hint') }}</span>
                </span>
                <ArrowIcon class-name="fs-way__arrow" />
            </a>
            <div v-else-if="location.address" class="fs-way">
                <span class="fs-way__icon" aria-hidden="true"><FaIcon :icon="icons.pin" /></span>
                <span>
                    <small>{{ $t('locations.address') }}</small>
                    <strong>{{ location.address }}</strong>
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

            <a v-if="email" :href="`mailto:${email}`" class="fs-way">
                <span class="fs-way__icon" aria-hidden="true"><FaIcon :icon="icons.mail" /></span>
                <span>
                    <small>{{ email === site?.email ? $t('contact.general_title') : $t('locations.email') }}</small>
                    <strong>{{ email }}</strong>
                </span>
                <ArrowIcon class-name="fs-way__arrow" />
            </a>
        </div>

        <!-- Same as the contact page: a plain heading and the icons, not another card. -->
        <div v-if="hasSocials" class="fs-contact__social">
            <h3>{{ $t('footer.follow') }}</h3>
            <SocialLinks variant="light" />
        </div>
    </div>
</template>

<script lang="ts">
import { faClock, faEnvelope } from '@fortawesome/free-regular-svg-icons';
import { faLocationDot, faPhone } from '@fortawesome/free-solid-svg-icons';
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

/** Address, phone, hours and email of one club as cards, then the social profiles, styled like the contact page. */
export default defineComponent({
    name: 'ClubContactCards',
    components: { ArrowIcon, FaIcon, SocialLinks },
    props: {
        location: { type: Object as PropType<LocationDetail>, required: true },
    },
    data() {
        return {
            icons: { pin: faLocationDot, phone: faPhone, clock: faClock, mail: faEnvelope },
            openNow: null as boolean | null,
        };
    },
    computed: {
        site(): SiteInfo | undefined {
            return this.$page.props.site;
        },
        /** The club's own address, or the general Fit Sport one, as on the contact page. */
        email(): string | null {
            return this.location.email || this.site?.email || null;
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
