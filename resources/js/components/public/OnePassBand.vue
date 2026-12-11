<template>
    <section class="fs-onepass-band" aria-labelledby="onepass-band-title">
        <div class="container-xxl">
            <div class="fs-onepass-band__grid">
                <div class="fs-onepass-band__copy">
                    <p class="fs-kicker">{{ $t('home.onepass_kicker') }}</p>
                    <OnePassLogo class="fs-onepass-band__logo" tone="dark" />
                    <h2 id="onepass-band-title" class="fs-onepass-band__title">{{ $t('home.onepass_title') }}</h2>
                    <div class="fs-onepass-band__text">
                        <p v-if="offer.best.savingPercent">
                            {{
                                $t('home.onepass_text', {
                                    months: offer.best.months,
                                    percent: offer.best.savingPercent,
                                })
                            }}
                        </p>
                        <p>{{ $t('home.onepass_programmes') }}</p>
                        <p>{{ $t('home.onepass_clubs') }}</p>
                        <p>{{ $t('home.onepass_payment') }}</p>
                    </div>
                    <Link :href="$url('one-pass')" class="fs-btn">
                        {{ $t('home.onepass_more') }}
                        <ArrowIcon />
                    </Link>
                </div>

                <ul class="fs-onepass-ticket" :aria-label="$t('nav.one-pass')">
                    <li
                        v-for="plan in offer.plans"
                        :key="plan.id"
                        class="fs-onepass-ticket__row"
                        :class="{ 'is-best': plan.id === offer.best.id }"
                    >
                        <span class="fs-onepass-ticket__name">
                            {{ $t('home.onepass_months', { months: plan.months }) }}
                            <small v-if="plan.id === offer.best.id">{{ $t('one_pass.best') }}</small>
                        </span>
                        <span class="fs-onepass-ticket__price">
                            <strong class="tabular">{{ plan.priceFormatted }}</strong>
                            <span>{{ $t('rsd') }} / {{ $t('pricing.per.month') }}</span>
                        </span>
                    </li>
                    <li v-if="offer.student" class="fs-onepass-ticket__row">
                        <span class="fs-onepass-ticket__name">
                            <Link :href="`${$url('one-pass')}#studenti`" class="fs-onepass-ticket__link">{{
                                $t('home.onepass_student', { months: offer.student.months })
                            }}</Link>
                        </span>
                        <span class="fs-onepass-ticket__price">
                            <strong class="tabular">{{ offer.student.priceFormatted }}</strong>
                            <span>{{ $t('rsd') }} / {{ $t('pricing.per.month') }}</span>
                        </span>
                    </li>
                    <li v-if="offer.monthly" class="fs-onepass-ticket__row is-regular">
                        <span class="fs-onepass-ticket__name">{{ $t('home.onepass_one_month') }}</span>
                        <span class="fs-onepass-ticket__price">
                            <strong class="tabular">{{ offer.monthly.priceFormatted }}</strong>
                            <span>{{ $t('rsd') }} / {{ $t('pricing.per.month') }}</span>
                        </span>
                    </li>
                </ul>
            </div>
        </div>
    </section>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import OnePassLogo from './OnePassLogo.vue';
import type { OnePassOffer } from '@/types/content';

/** Home page feature for One Pass: the headline price, the terms side by side and a link to the full page. */
export default defineComponent({
    name: 'OnePassBand',
    components: { Link, ArrowIcon, OnePassLogo },
    props: {
        offer: { type: Object as PropType<OnePassOffer>, required: true },
    },
});
</script>
