<template>
    <div class="fs-prices">
        <section v-for="group in groups" :key="group.key" class="fs-pricegroup" :aria-labelledby="`pg-${group.key}`">
            <div class="fs-pricegroup__title" :class="{ 'fs-pricegroup__title--onepass': group.key === 'one-pass' }">
                <h3 :id="`pg-${group.key}`">
                    <OnePassLogo v-if="group.key === 'one-pass'" tone="light" :alt="group.title" />
                    <template v-else>{{ group.title }}</template>
                </h3>
                <p v-if="group.description">{{ group.description }}</p>
                <Link v-if="group.key === 'one-pass'" :href="$url('one-pass')" class="fs-link-arrow">
                    {{ $t('pricing.one_pass_more') }}
                    <ArrowIcon class-name="" />
                </Link>
                <Link v-else-if="group.key === 'studenti'" :href="`${$url('one-pass')}#studenti`" class="fs-link-arrow">
                    {{ $t('pricing.student_more') }}
                    <ArrowIcon class-name="" />
                </Link>
            </div>
            <div
                v-if="group.note && (group.noteKind === 'fitpass' || group.noteKind === 'fitpass-no')"
                class="fs-fitpass-card"
                :class="{ 'fs-fitpass-card--no': group.noteKind === 'fitpass-no' }"
            >
                <!-- The official FitPass app icon (App Store, 04.12.2026). -->
                <img
                    src="/img/fitpass/fitpass-app-icon-120.webp"
                    alt="FitPass"
                    class="fs-fitpass-card__logo"
                    width="40"
                    height="40"
                    loading="lazy"
                />
                <p class="fs-fitpass-card__text">{{ group.note }}</p>
                <span class="fs-fitpass-card__check" aria-hidden="true">
                    <FaIcon :icon="group.noteKind === 'fitpass-no' ? crossIcon : checkIcon" />
                </span>
            </div>
            <div v-else-if="group.note" class="fs-pricegroup__note">
                <span class="fs-pricegroup__note-icon" aria-hidden="true"><FaIcon :icon="infoIcon" /></span>
                <p>{{ group.note }}</p>
            </div>
            <div
                v-for="plan in group.plans"
                :key="plan.id"
                class="fs-price-row"
                :class="{ 'fs-price-row--featured': plan.featured }"
            >
                <div>
                    <span v-if="plan.featured" class="fs-price-row__flag">{{ $t('pricing.featured') }}</span>
                    <h4>
                        {{ $nb(plan.name) }}
                        <span v-if="plan.demo" class="fs-demo-badge">{{ $t('demo') }}</span>
                    </h4>
                    <p v-if="plan.description">{{ $nb(plan.description) }}</p>
                    <div v-if="plan.onePassRates && plan.onePassRates.length" class="fs-price-row__onepass">
                        <span class="fs-price-row__onepass-label">{{ $t('pricing.with_one_pass') }}</span>
                        <span v-for="rate in plan.onePassRates" :key="rate.months" class="fs-price-row__rate">
                            <strong class="tabular">{{ rate.priceFormatted }} {{ $t('rsd') }}</strong>
                            {{ $t('pricing.rate_term', { months: rate.months }) }}
                        </span>
                    </div>
                </div>
                <div class="fs-price-row__amount">
                    <strong>{{ plan.priceFormatted }}</strong>
                    <span>{{ $t('rsd') }} / {{ $t(`pricing.per.${plan.unit}`) }}</span>
                </div>
                <p v-if="plan.commitmentMonths" class="fs-price-row__note fs-price-row__note--commitment">
                    {{
                        $t('pricing.commitment', {
                            months: plan.commitmentMonths,
                            total: plan.commitmentTotalFormatted || '',
                        })
                    }}
                </p>
                <p v-if="plan.conditions || plan.needsConfirmation" class="fs-price-row__note">
                    <template v-if="plan.conditions">{{ $nb(plan.conditions) }}</template>
                    <template v-if="plan.conditions && plan.needsConfirmation"> · </template>
                    <template v-if="plan.needsConfirmation">{{ $t('pricing.needs_confirmation') }}</template>
                </p>
            </div>
        </section>
    </div>
</template>

<script lang="ts">
import { faCheck, faInfo, faXmark } from '@fortawesome/free-solid-svg-icons';
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import FaIcon from '@/components/ui/FaIcon.vue';
import OnePassLogo from './OnePassLogo.vue';
import type { PriceGroup } from '@/types/content';

/** Price list grouped by category; the One Pass group carries its badge and a link to the One Pass page. */
export default defineComponent({
    name: 'PriceList',
    components: { Link, ArrowIcon, FaIcon, OnePassLogo },
    props: {
        groups: { type: Array as PropType<PriceGroup[]>, required: true },
    },
    data() {
        return { infoIcon: faInfo, checkIcon: faCheck, crossIcon: faXmark };
    },
});
</script>
