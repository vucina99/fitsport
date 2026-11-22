<template>
    <div>
        <PageHead
            :title="page.title"
            :lead="page.lead || ''"
            :kicker="$t('nav.pricing')"
            :crumbs="[{ label: page.title }]"
        />

        <section class="fs-section">
            <div class="container-xxl">
                <div class="row g-4 g-lg-5">
                    <div class="col-lg-4">
                        <div class="fs-sticky-aside">
                            <template v-if="locations.length > 1">
                                <h2 class="h6 mb-3">{{ $t('pricing.location') }}</h2>
                                <div class="fs-segmented mb-4" role="group" :aria-label="$t('pricing.location')">
                                    <Link
                                        v-for="location in locations"
                                        :key="location.slug"
                                        :href="locationHref(location.slug)"
                                        :aria-current="location.slug === selected ? 'true' : undefined"
                                        preserve-scroll
                                        :only="['groups', 'selected', 'seo', 'hasUnconfirmed']"
                                    >
                                        {{ location.name }}
                                        <span v-if="location.demo" class="fs-demo-badge">{{ $t('demo') }}</span>
                                    </Link>
                                </div>
                            </template>
                            <p v-if="showsDemo" class="fs-note">{{ $t('pricing.demo_note') }}</p>
                            <p class="text-soft">{{ $t('pricing.payment_note') }}</p>
                            <div v-if="page.body" class="fs-prose small" v-html="page.body"></div>
                            <Link :href="$url('contact')" class="fs-btn mt-3">
                                {{ $t('drawer.cta') }}
                                <ArrowIcon />
                            </Link>
                        </div>
                    </div>
                    <div class="col-lg-8">
                        <PriceList v-if="groups.length" :groups="groups" />
                        <p v-else class="fs-note">{{ $t('pricing.empty') }}</p>
                    </div>
                </div>
            </div>
        </section>

        <CtaBand />
    </div>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import CtaBand from '@/components/public/CtaBand.vue';
import PageHead from '@/components/public/PageHead.vue';
import PriceList from '@/components/public/PriceList.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { LocationOption, PagePayload, PriceGroup } from '@/types/content';

export default defineComponent({
    name: 'PricingPage',
    components: { Link, ArrowIcon, CtaBand, PageHead, PriceList },
    layout: PublicLayout,
    props: {
        page: { type: Object as PropType<PagePayload>, required: true },
        locations: { type: Array as PropType<LocationOption[]>, default: () => [] },
        selected: { type: String as PropType<string | null>, default: null },
        groups: { type: Array as PropType<PriceGroup[]>, default: () => [] },
        hasUnconfirmed: { type: Boolean, default: false },
    },
    computed: {
        selectedLocation(): LocationOption | undefined {
            return this.locations.find((location) => location.slug === this.selected);
        },
        /** Sample prices (demo club, or a club whose prices are not confirmed yet) are always explained. */
        showsDemo(): boolean {
            return (
                Boolean(this.selectedLocation?.demo) ||
                this.groups.some((group) => group.plans.some((plan) => plan.demo))
            );
        },
    },
    methods: {
        locationHref(slug: string): string {
            const first = this.locations[0]?.slug;
            return slug === first
                ? this.$url('pricing')
                : `${this.$url('pricing')}?location=${encodeURIComponent(slug)}`;
        },
    },
});
</script>
