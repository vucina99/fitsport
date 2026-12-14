<template>
    <div>
        <section class="fs-onepass-hero">
            <div class="container-xxl">
                <nav class="fs-crumbs" :aria-label="$t('breadcrumb')">
                    <ol>
                        <li>
                            <Link :href="$url('home')">{{ $t('nav.home') }}</Link>
                        </li>
                        <li>
                            <span aria-current="page">{{ page.title }}</span>
                        </li>
                    </ol>
                </nav>
                <div class="fs-onepass-hero__text">
                    <p class="fs-kicker">{{ $t('one_pass.kicker') }}</p>
                    <h1 class="fs-onepass-hero__title">
                        <OnePassLogo tone="dark" eager />
                    </h1>
                    <p v-if="offer" class="fs-onepass-hero__headline">
                        {{ $t('one_pass.headline', { percent: offer.best.savingPercent }) }}
                    </p>
                    <p v-if="page.lead" class="fs-onepass-hero__lead">{{ $nb(page.lead) }}</p>
                    <p v-if="offer && offer.demo" class="fs-note">{{ $t('pricing.demo_note') }}</p>
                    <div class="fs-onepass-hero__actions">
                        <Link :href="$url('contact')" class="fs-btn">
                            {{ $t('one_pass.cta') }}
                            <ArrowIcon />
                        </Link>
                        <Link :href="$url('pricing')" class="fs-btn fs-btn--ghost">{{
                            $t('one_pass.cta_pricing')
                        }}</Link>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="offer" class="fs-section" aria-labelledby="op-prices">
            <div class="container-xxl">
                <header class="fs-section__head fs-onepass-head">
                    <p class="fs-kicker">{{ $t('one_pass.prices_kicker') }}</p>
                    <h2 id="op-prices">{{ $t('one_pass.prices_title') }}</h2>
                    <p class="text-soft">{{ $t('one_pass.prices_lead') }}</p>
                </header>

                <div class="fs-onepass-plans">
                    <article
                        v-for="plan in offer.plans"
                        :key="plan.id"
                        class="fs-opcard"
                        :class="{ 'fs-opcard--best': plan.id === offer.best.id }"
                        :aria-labelledby="`op-plan-${plan.id}`"
                    >
                        <p v-if="plan.id === offer.best.id" class="fs-opcard__flag">{{ $t('one_pass.best') }}</p>
                        <h3 :id="`op-plan-${plan.id}`" class="fs-opcard__name">{{ $nb(plan.name) }}</h3>
                        <p class="fs-opcard__price">
                            <span class="fs-numeral">{{ plan.priceFormatted }}</span>
                            <span>{{ $t('rsd') }} / {{ $t('one_pass.per_month') }}</span>
                        </p>
                        <ul class="fs-opcard__facts">
                            <li>{{ $t('one_pass.for_months', { months: plan.months }) }}</li>
                            <li>{{ $t('one_pass.total', { total: plan.totalFormatted }) }}</li>
                        </ul>
                        <p v-if="plan.savingFormatted" class="fs-opcard__saving">
                            <strong>{{ $t('one_pass.saving', { amount: plan.savingFormatted }) }}</strong>
                            {{ $t('one_pass.saving_note') }}
                        </p>
                        <p v-if="plan.conditions" class="fs-opcard__note">{{ plan.conditions }}</p>
                    </article>

                    <article
                        v-if="offer.monthly"
                        class="fs-opcard fs-opcard--regular"
                        aria-labelledby="op-plan-regular"
                    >
                        <p class="fs-opcard__flag">{{ $t('one_pass.regular_title') }}</p>
                        <h3 id="op-plan-regular" class="fs-opcard__name">{{ offer.monthly.name }}</h3>
                        <p class="fs-opcard__price">
                            <span class="fs-numeral">{{ offer.monthly.priceFormatted }}</span>
                            <span>{{ $t('rsd') }} / {{ $t('one_pass.per_month') }}</span>
                        </p>
                        <p class="fs-opcard__note">{{ $t('one_pass.regular_note') }}</p>
                    </article>
                </div>

                <ul v-if="offer.annual" class="fs-onepass-extras">
                    <li>
                        <strong>{{ $t('one_pass.annual_title') }}</strong>
                        {{
                            $t('one_pass.annual_text', {
                                price: offer.annual.priceFormatted,
                                saving: offer.annual.savingFormatted || '0',
                            })
                        }}
                    </li>
                </ul>
            </div>
        </section>

        <section class="fs-section fs-section--paper" aria-labelledby="op-how">
            <div class="container-xxl">
                <header class="fs-section__head fs-onepass-head">
                    <p class="fs-kicker">{{ $t('one_pass.how_kicker') }}</p>
                    <h2 id="op-how">{{ $t('one_pass.how_title') }}</h2>
                    <p class="text-soft">{{ $t('one_pass.how_lead') }}</p>
                </header>
                <ol class="fs-opflow">
                    <li v-for="(step, index) in steps" :key="step" class="fs-opflow__step">
                        <span class="fs-opflow__num" aria-hidden="true">{{ index + 1 }}</span>
                        <div class="fs-opflow__body">
                            <h3>{{ $t(`one_pass.step_${step}_title`) }}</h3>
                            <p>{{ $t(`one_pass.step_${step}_text`) }}</p>
                        </div>
                    </li>
                </ol>

                <div class="fs-opapp" role="region" aria-labelledby="op-app">
                    <div class="fs-opapp__text">
                        <p class="fs-kicker">{{ $t('one_pass.app_kicker') }}</p>
                        <h3 id="op-app" class="fs-opapp__title">{{ $t('one_pass.app_title') }}</h3>
                        <p class="fs-opapp__lead">{{ $t('one_pass.app_lead') }}</p>
                        <ul class="fs-opapp__points">
                            <li v-for="point in appPoints" :key="point">
                                <svg viewBox="0 0 16 16" aria-hidden="true" focusable="false">
                                    <path
                                        d="M3 8.5l3 3 7-7"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                </svg>
                                {{ $t(`one_pass.app_point_${point}`) }}
                            </li>
                        </ul>
                        <StoreBadges night />
                    </div>
                    <div class="fs-opapp__visual" aria-hidden="true">
                        <div class="fs-opphone">
                            <div class="fs-opphone__screen">
                                <img
                                    class="fs-opphone__app"
                                    src="/img/partneri/GoFitness-360.webp"
                                    alt=""
                                    width="360"
                                    height="59"
                                    loading="lazy"
                                    decoding="async"
                                />
                                <span class="fs-opphone__qr"><QrArt /></span>
                                <span class="fs-opphone__hint">{{ $t('one_pass.app_phone_hint') }}</span>
                            </div>
                        </div>
                        <span class="fs-opapp__chip">
                            <svg viewBox="0 0 16 16" focusable="false">
                                <path
                                    d="M3 8.5l3 3 7-7"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2.2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />
                            </svg>
                            {{ $t('one_pass.app_phone_chip') }}
                        </span>
                    </div>
                </div>
            </div>
        </section>

        <section id="zamrzavanje" class="fs-section" aria-labelledby="op-freeze">
            <div class="container-xxl">
                <div class="fs-opfreeze">
                    <header class="fs-onepass-head">
                        <p class="fs-kicker">{{ $t('one_pass.freeze_kicker') }}</p>
                        <h2 id="op-freeze">{{ $t('one_pass.freeze_title') }}</h2>
                        <p class="text-soft">{{ $t('one_pass.freeze_lead') }}</p>
                    </header>
                    <dl class="fs-opfreeze__terms">
                        <div v-for="term in freezeTerms" :key="term" class="fs-opfreeze__term">
                            <dt>{{ $t(`one_pass.freeze_${term}_term`) }}</dt>
                            <dd>
                                <strong>{{ $t(`one_pass.freeze_${term}_value`) }}</strong>
                                <span>{{ $t('one_pass.freeze_term_note') }}</span>
                            </dd>
                            <svg class="fs-opfreeze__flake" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                <path
                                    d="M12 2v20M3.34 7l17.32 10M3.34 17 20.66 7M9.5 3.5 12 6l2.5-2.5M9.5 20.5 12 18l2.5 2.5"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.4"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />
                            </svg>
                        </div>
                    </dl>
                </div>

                <figure class="fs-opfreeze__viz">
                    <h3 class="fs-opfreeze__viz-title">{{ $t('one_pass.freeze_viz_title') }}</h3>
                    <div class="fs-opfreeze__ends" aria-hidden="true">
                        <span>{{ $t('one_pass.freeze_viz_start') }}</span>
                        <span>{{ $t('one_pass.freeze_viz_end') }}</span>
                    </div>
                    <div class="fs-opfreeze__track" aria-hidden="true">
                        <span class="fs-opfreeze__seg is-train"></span>
                        <span class="fs-opfreeze__seg is-pause"></span>
                        <span class="fs-opfreeze__seg is-train"></span>
                        <span class="fs-opfreeze__seg is-extra"></span>
                    </div>
                    <div class="fs-opfreeze__was" aria-hidden="true">
                        <span>{{ $t('one_pass.freeze_viz_was') }}</span>
                    </div>
                    <ul class="fs-opfreeze__legend" aria-hidden="true">
                        <li class="is-train">{{ $t('one_pass.freeze_viz_train') }}</li>
                        <li class="is-pause">{{ $t('one_pass.freeze_viz_pause') }}</li>
                        <li class="is-extra">{{ $t('one_pass.freeze_viz_extra') }}</li>
                    </ul>
                    <figcaption>{{ $t('one_pass.freeze_extend_text') }}</figcaption>
                </figure>

                <div class="fs-opfreeze__rules">
                    <div class="fs-opfreeze__rule">
                        <span class="fs-opfreeze__week" aria-hidden="true">
                            <span v-for="day in 7" :key="day"></span>
                        </span>
                        <h3>{{ $t('one_pass.freeze_min_title') }}</h3>
                        <p>{{ $t('one_pass.freeze_min_text') }}</p>
                    </div>
                    <div class="fs-opfreeze__rule">
                        <h3>{{ $t('one_pass.freeze_how_title') }}</h3>
                        <p>{{ $t('one_pass.freeze_how') }}</p>
                        <a v-if="callClub" :href="callClub.phoneHref || ''" class="fs-link-arrow">
                            {{ $t('locations.call') }} {{ callClub.phone }}
                            <ArrowIcon class-name="" />
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <section id="raskid" class="fs-section fs-section--paper" aria-labelledby="op-cancel">
            <div class="container-xxl">
                <div class="fs-opcancel">
                    <header class="fs-onepass-head">
                        <p class="fs-kicker">{{ $t('one_pass.cancel_kicker') }}</p>
                        <h2 id="op-cancel">{{ $t('one_pass.cancel_title') }}</h2>
                        <p class="text-soft">{{ $t('one_pass.cancel_lead') }}</p>
                    </header>

                    <figure v-if="cancelExample" class="fs-opcancel__viz">
                        <h3 class="fs-opcancel__viz-title">{{ $t('one_pass.cancel_viz_title') }}</h3>
                        <ol class="fs-opcancel__months" aria-hidden="true">
                            <li v-for="month in cancelMonths" :key="month" class="fs-opcancel__month">
                                <span class="fs-opcancel__total tabular">{{ cancelExample.regular }}</span>
                                <span class="fs-opcancel__bar">
                                    <span
                                        class="fs-opcancel__seg is-extra tabular"
                                        :style="{ flexGrow: cancelExample.differenceAmount }"
                                        >+{{ cancelExample.difference }}</span
                                    >
                                    <span
                                        class="fs-opcancel__seg is-paid tabular"
                                        :style="{ flexGrow: cancelExample.priceAmount }"
                                        >{{ cancelExample.price }}</span
                                    >
                                </span>
                                <span class="fs-opcancel__label">{{ $t('one_pass.cancel_viz_month', { month }) }}</span>
                            </li>
                        </ol>
                        <ul class="fs-opcancel__legend" aria-hidden="true">
                            <li class="is-paid">{{ $t('one_pass.cancel_viz_paid') }}</li>
                            <li class="is-extra">{{ $t('one_pass.cancel_viz_extra') }}</li>
                        </ul>
                        <figcaption>
                            {{
                                $t('one_pass.cancel_viz_text', {
                                    months: cancelExample.months,
                                    price: cancelExample.price,
                                    regular: cancelExample.regular,
                                    difference: cancelExample.difference,
                                })
                            }}
                        </figcaption>
                    </figure>
                </div>

                <div class="fs-opfreeze__rules">
                    <div class="fs-opfreeze__rule fs-opcancel__rule">
                        <h3>{{ $t('one_pass.cancel_terms_title') }}</h3>
                        <p>{{ $t('one_pass.cancel_terms_text') }}</p>
                    </div>
                    <div class="fs-opfreeze__rule fs-opcancel__rule">
                        <h3>{{ $t('one_pass.cancel_call_title') }}</h3>
                        <p>{{ $t('one_pass.cancel_call_text') }}</p>
                        <a v-if="callClub" :href="callClub.phoneHref || ''" class="fs-link-arrow">
                            {{ $t('locations.call') }} {{ callClub.phone }}
                            <ArrowIcon class-name="" />
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="offer && offer.yearly.length > 1" class="fs-section" aria-labelledby="op-compare">
            <div class="container-xxl">
                <div class="fs-onepass-compare">
                    <header class="fs-onepass-head">
                        <p class="fs-kicker">{{ $t('one_pass.compare_kicker') }}</p>
                        <h2 id="op-compare">{{ $t('one_pass.compare_title') }}</h2>
                        <p class="text-soft">{{ $t('one_pass.compare_note') }}</p>
                    </header>
                    <ul class="fs-yearbars">
                        <li
                            v-for="row in offer.yearly"
                            :key="row.key"
                            class="fs-yearbar"
                            :class="`fs-yearbar--${row.key}`"
                        >
                            <span class="fs-yearbar__label">{{ row.label }}</span>
                            <span class="fs-yearbar__track" aria-hidden="true">
                                <span class="fs-yearbar__fill" :style="{ width: barWidth(row.amount) }"></span>
                            </span>
                            <span class="fs-yearbar__amount tabular">
                                {{ row.formatted }} {{ $t('rsd') }}
                                <small v-if="row.savingFormatted">{{
                                    $t('one_pass.compare_saving', { amount: row.savingFormatted })
                                }}</small>
                            </span>
                        </li>
                    </ul>
                </div>
            </div>
        </section>

        <section
            v-if="offer && offer.student"
            id="studenti"
            class="fs-section fs-section--paper"
            aria-labelledby="op-students"
        >
            <div class="container-xxl">
                <div class="row gx-4 gx-lg-5 gy-5 align-items-center">
                    <div class="col-lg-6">
                        <p class="fs-kicker">{{ $t('one_pass.student_kicker') }}</p>
                        <h2 id="op-students">{{ $t('one_pass.student_title') }}</h2>
                        <div class="fs-onepass-student__text">
                            <p>{{ $t('one_pass.student_p1') }}</p>
                            <p>{{ $t('one_pass.student_p2') }}</p>
                            <p>{{ $t('one_pass.student_p3') }}</p>
                        </div>
                    </div>
                    <div class="col-lg-5 offset-lg-1">
                        <article class="fs-opcard fs-opcard--best" aria-labelledby="op-plan-student">
                            <p class="fs-opcard__flag">{{ $t('one_pass.student_flag') }}</p>
                            <h3 id="op-plan-student" class="fs-opcard__name">{{ $nb(offer.student.name) }}</h3>
                            <p class="fs-opcard__price">
                                <span class="fs-numeral">{{ offer.student.priceFormatted }}</span>
                                <span>{{ $t('rsd') }} / {{ $t('one_pass.per_month') }}</span>
                            </p>
                            <ul class="fs-opcard__facts">
                                <li>{{ $t('one_pass.for_months', { months: offer.student.months }) }}</li>
                                <li>{{ $t('one_pass.total', { total: offer.student.totalFormatted }) }}</li>
                            </ul>
                            <p v-if="offer.student.savingFormatted" class="fs-opcard__saving">
                                <strong>{{ $t('one_pass.saving', { amount: offer.student.savingFormatted }) }}</strong>
                                {{ $t('one_pass.saving_note') }}
                            </p>
                            <p v-if="offer.student.belowRegularFormatted" class="fs-opcard__note">
                                {{
                                    $t('one_pass.student_below', {
                                        amount: offer.student.belowRegularFormatted,
                                        months: offer.student.regularMonths,
                                    })
                                }}
                            </p>
                            <p v-if="offer.student.conditions" class="fs-opcard__note">
                                {{ offer.student.conditions }}
                            </p>
                            <Link :href="$url('contact')" class="fs-btn mt-2">
                                {{ $t('one_pass.student_cta') }}
                                <ArrowIcon />
                            </Link>
                        </article>
                    </div>
                </div>
            </div>
        </section>

        <section class="fs-section fs-section--deep" aria-labelledby="op-clubs">
            <div class="container-xxl">
                <div class="row gx-4 gx-lg-5 gy-5">
                    <div class="col-lg-5">
                        <p class="fs-kicker">{{ $t('one_pass.clubs_kicker') }}</p>
                        <h2 id="op-clubs">{{ $t('one_pass.clubs_title') }}</h2>
                        <p class="text-soft">{{ $t('one_pass.clubs_text') }}</p>
                        <ul v-if="clubs.length" class="fs-onepass-clubs">
                            <li v-for="club in clubs" :key="club.slug">
                                <Link :href="club.href" class="fs-onepass-clubs__name">
                                    Fit Sport {{ club.name }}
                                    <span v-if="club.demo" class="fs-demo-badge ms-1">{{ $t('demo') }}</span>
                                    <span v-if="club.openingSoon" class="fs-soon-badge ms-1">{{
                                        $t('locations.opening_soon')
                                    }}</span>
                                </Link>
                                <span v-if="club.address" class="fs-onepass-clubs__address">
                                    <MapLink :href="club.mapsHref" :address="club.address" />
                                </span>
                            </li>
                        </ul>
                    </div>
                    <div v-if="classes.length" class="col-lg-6 offset-lg-1">
                        <h3 class="h4">{{ $t('one_pass.classes_title', { club: classesLocation || '' }) }}</h3>
                        <p class="text-soft">{{ $t('one_pass.classes_text') }}</p>
                        <p v-if="classDeal" class="fs-onepass-deal">{{ classDeal }}</p>
                        <ul class="fs-onepass-classes">
                            <li v-for="item in classes" :key="item.slug || item.type">
                                <div class="fs-onepass-classes__head">
                                    <strong>{{ item.type }}</strong>
                                    <span
                                        class="fs-onepass-tag"
                                        :class="item.included ? 'is-included' : 'is-separate'"
                                        >{{ item.included ? $t('one_pass.included') : $t('one_pass.separate') }}</span
                                    >
                                    <span v-if="item.demo" class="fs-demo-badge">{{ $t('demo') }}</span>
                                </div>
                                <p v-if="item.trainer" class="fs-onepass-classes__trainer">{{ item.trainer }}</p>
                                <ul class="fs-onepass-classes__slots">
                                    <li v-for="slot in item.slots" :key="slot.time">
                                        <time class="tabular">{{ slot.time }}</time>
                                        <span>{{ dayList(slot.days) }}</span>
                                    </li>
                                </ul>
                            </li>
                        </ul>
                        <Link :href="$url('schedule')" class="fs-link-arrow mt-3">
                            {{ $t('one_pass.schedule_link') }}
                            <ArrowIcon class-name="" />
                        </Link>
                    </div>
                </div>
            </div>
        </section>

        <section class="fs-section" aria-labelledby="op-faq">
            <div class="container-xxl">
                <div class="row gx-4 gx-lg-5 gy-5">
                    <div class="col-lg-4">
                        <p class="fs-kicker">{{ $t('one_pass.faq_kicker') }}</p>
                        <h2 id="op-faq">{{ $t('one_pass.faq_title') }}</h2>
                    </div>
                    <div class="col-lg-8">
                        <div class="fs-faq">
                            <details v-for="item in faq" :key="item.key">
                                <summary>{{ item.question }}</summary>
                                <div class="fs-faq__answer">
                                    <p class="mb-0">{{ item.answer }}</p>
                                </div>
                            </details>
                        </div>
                        <div v-if="page.body" class="fs-prose mt-5" v-html="page.body"></div>
                    </div>
                </div>
            </div>
        </section>

        <CtaBand
            :title="$t('one_pass.cta')"
            :text="$t('one_pass.a_start')"
            :action-label="$t('nav.contact')"
            :action-href="$url('contact')"
            :show-clubs="!!callClub"
            :secondary-label="callClub ? `${$t('locations.call')} ${callClub.phone}` : ''"
            :secondary-href="callClub?.phoneHref || ''"
        />
    </div>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import CtaBand from '@/components/public/CtaBand.vue';
import MapLink from '@/components/public/MapLink.vue';
import OnePassLogo from '@/components/public/OnePassLogo.vue';
import StoreBadges from '@/components/public/StoreBadges.vue';
import QrArt from '@/components/ui/QrArt.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { OnePassClass, OnePassOffer, PagePayload, PricePlanItem } from '@/types/content';
import type { SiteLocation } from '@/types/models';

interface FaqItem {
    key: string;
    question: string;
    answer: string;
}

/** The sign-up flow in order: shown as steps 1 to 4 (owner, 10.12.2026). */
const STEPS = ['choose', 'contract', 'app', 'entry'] as const;
const APP_POINTS = ['entry', 'payment', 'free'] as const;
const FREEZE_TERMS = ['12', '6'] as const;
/** The owner's example: the agreement ended after the fourth month (11.12.2026). */
const CANCEL_MONTHS = 4;

/** Ending a One Pass agreement early, worked out from the price list. */
interface CancelExample {
    months: number;
    price: string;
    priceAmount: number;
    regular: string;
    difference: string;
    differenceAmount: number;
}

/** One Pass landing page. Every amount comes from the main club's published price list. */
export default defineComponent({
    name: 'OnePassPage',
    components: { Link, ArrowIcon, CtaBand, MapLink, OnePassLogo, QrArt, StoreBadges },
    layout: PublicLayout,
    props: {
        page: { type: Object as PropType<PagePayload>, required: true },
        offer: { type: Object as PropType<OnePassOffer | null>, default: null },
        classes: { type: Array as PropType<OnePassClass[]>, default: () => [] },
        classesLocation: { type: String as PropType<string | null>, default: null },
    },
    data() {
        return { steps: STEPS, appPoints: APP_POINTS, freezeTerms: FREEZE_TERMS, cancelMonths: CANCEL_MONTHS };
    },
    computed: {
        clubs(): SiteLocation[] {
            return this.$page.props.site.locations ?? [];
        },
        /** The number to call about One Pass: Big Fashion (owner, 04.12.2026). */
        callClub(): SiteLocation | null {
            return this.clubs.find((club) => club.slug === 'big-fashion-pancevo' && club.phoneHref) ?? null;
        },
        /** "Tae Bo i HIIT uz Fit Sport One Pass plaćaš 3.000 RSD mesečno na 12 meseci ili ...", from the price list. */
        classDeal(): string | null {
            const covered = (this.offer?.group ?? []).filter((plan) => plan.onePassRates && plan.onePassRates.length);
            const [first] = covered;
            if (!first) {
                return null;
            }
            const names = covered.map((plan) => plan.name);
            const last = names.pop() ?? first.name;
            const programmes = names.length ? `${names.join(', ')} ${this.$t('one_pass.and')} ${last}` : last;
            return this.$t('one_pass.classes_deal', {
                programmes,
                rates: this.rateList(first),
                regular: first.priceFormatted,
            });
        },
        yearlyMax(): number {
            return Math.max(0, ...(this.offer?.yearly ?? []).map((row) => row.amount));
        },
        /**
         * Ending a 6 or 12 month agreement early: the months used are recharged at the
         * standard monthly price (owner, 11.12.2026). Needs both prices to give the example.
         */
        cancelExample(): CancelExample | null {
            const best = this.offer?.best;
            const monthly = this.offer?.monthly;
            if (!best || !monthly || !best.monthlySavingFormatted || best.monthlySaving <= 0) {
                return null;
            }
            return {
                months: best.months,
                price: best.priceFormatted,
                priceAmount: best.price,
                regular: monthly.priceFormatted,
                difference: best.monthlySavingFormatted,
                differenceAmount: best.monthlySaving,
            };
        },
        cancelFaq(): FaqItem[] {
            const example = this.cancelExample;
            if (!example) {
                return [];
            }
            return [
                {
                    key: 'cancel',
                    question: this.$t('one_pass.q_cancel'),
                    answer: this.$t('one_pass.a_cancel', {
                        regular: example.regular,
                        months: example.months,
                        price: example.price,
                        difference: example.difference,
                    }),
                },
            ];
        },
        faq(): FaqItem[] {
            const club = this.classesLocation || '';
            const items: FaqItem[] = [
                { key: 'what', question: this.$t('one_pass.q_what'), answer: this.$t('one_pass.a_what') },
                { key: 'pay', question: this.$t('one_pass.q_pay'), answer: this.$t('one_pass.a_pay') },
                { key: 'contract', question: this.$t('one_pass.q_contract'), answer: this.$t('one_pass.a_contract') },
                { key: 'entry', question: this.$t('one_pass.q_entry'), answer: this.$t('one_pass.a_entry') },
                { key: 'freeze', question: this.$t('one_pass.q_freeze'), answer: this.$t('one_pass.a_freeze') },
                {
                    key: 'freeze_min',
                    question: this.$t('one_pass.q_freeze_min'),
                    answer: this.$t('one_pass.a_freeze_min'),
                },
                ...this.cancelFaq,
                { key: 'clubs', question: this.$t('one_pass.q_clubs'), answer: this.$t('one_pass.a_clubs', { club }) },
                { key: 'yoga', question: this.$t('one_pass.q_yoga'), answer: this.$t('one_pass.a_yoga') },
            ];
            const annual = this.offer?.annual;
            if (annual) {
                items.push({
                    key: 'annual',
                    question: this.$t('one_pass.q_annual'),
                    answer: this.$t('one_pass.a_annual', {
                        price: annual.priceFormatted,
                        saving: annual.savingFormatted || '0',
                    }),
                });
            }
            items.push({ key: 'start', question: this.$t('one_pass.q_start'), answer: this.$t('one_pass.a_start') });
            return items;
        },
    },
    methods: {
        barWidth(amount: number): string {
            return this.yearlyMax > 0 ? `${Math.max(8, Math.round((amount / this.yearlyMax) * 100))}%` : '0%';
        },
        /** "3.000 RSD mesečno na 12 meseci ili 3.600 RSD mesečno na 6 meseci" */
        rateList(plan: PricePlanItem): string {
            return (plan.onePassRates ?? [])
                .map((rate) => this.$t('pricing.rate', { price: rate.priceFormatted, months: rate.months }))
                .join(` ${this.$t('one_pass.or')} `);
        },
        dayList(days: number[]): string {
            return days.map((day) => this.$t(`days_short.${day}`)).join(', ');
        },
    },
});
</script>
