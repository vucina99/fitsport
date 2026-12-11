<template>
    <div>
        <PageHead
            class="fs-pagehead--content"
            :title="page.title"
            :lead="page.lead || ''"
            :crumbs="[{ label: page.title }]"
        />

        <section class="fs-section">
            <div class="container-xxl">
                <div v-if="page.body" class="fs-prose fs-partners-intro" v-html="page.body"></div>
                <p v-if="hasDemo" class="fs-note fs-content-note" role="note">{{ $t('partners.demo_note') }}</p>

                <ul v-if="featured.length" class="fs-partners">
                    <li v-for="partner in featured" :key="partner.id" class="fs-partner">
                        <div
                            class="fs-partner__mark"
                            :class="`fs-partner__mark--${partner.surface}`"
                            aria-hidden="true"
                        >
                            <img
                                v-if="partner.logo"
                                :src="partner.logo.src"
                                alt=""
                                :width="partner.logo.width"
                                :height="partner.logo.height"
                                :style="logoStyle(partner)"
                                loading="lazy"
                                decoding="async"
                            />
                            <span v-else class="fs-partner__initials">{{ initials(partner.name) }}</span>
                        </div>
                        <div class="fs-partner__body">
                            <p v-if="partner.category" class="fs-kicker">{{ partner.category }}</p>
                            <h2 class="fs-partner__name">
                                {{ partner.name }}
                                <span v-if="partner.demo" class="fs-demo-badge">{{ $t('demo') }}</span>
                            </h2>
                            <p v-if="partner.description" class="fs-partner__text">{{ partner.description }}</p>
                            <p v-if="partner.benefit" class="fs-partner__benefit">
                                <span class="fs-partner__benefit-label">{{ $t('partners.benefit') }}</span>
                                {{ partner.benefit }}
                            </p>
                            <a
                                v-if="partner.url"
                                :href="partner.url"
                                class="fs-link-arrow fs-partner__link"
                                target="_blank"
                                rel="sponsored noopener"
                            >
                                {{ $t('partners.visit') }}
                                <span class="visually-hidden">{{ partner.name }}, {{ $t('opens_new_tab') }}</span>
                                <ArrowIcon class-name="" />
                            </a>
                        </div>
                    </li>
                </ul>
                <EmptyState v-else-if="!equipment.length" :text="$t('partners.empty')" variant="lanes" tone="dark" />
            </div>
        </section>

        <section
            v-if="equipment.length"
            class="fs-section fs-section--paper fs-brands"
            aria-labelledby="partners-equipment"
        >
            <div class="container-xxl">
                <div class="fs-brands__head">
                    <p class="fs-kicker">{{ $t('partners.equipment_kicker') }}</p>
                    <h2 id="partners-equipment" class="fs-brands__title">{{ $t('partners.equipment_title') }}</h2>
                    <p class="fs-brands__lead">{{ $t('partners.equipment_lead') }}</p>
                    <p class="fs-brands__lead">{{ $t('partners.equipment_text') }}</p>
                </div>

                <!-- Logo collage: the first brand takes the large tile, the others share the rest. -->
                <ul class="fs-brands__collage">
                    <li
                        v-for="brand in equipment"
                        :key="brand.id"
                        class="fs-brand"
                        :class="`fs-brand--${brand.surface}`"
                    >
                        <img
                            v-if="brand.logo"
                            :src="brand.logo.src"
                            :alt="brand.name"
                            :width="brand.logo.width"
                            :height="brand.logo.height"
                            :style="logoStyle(brand)"
                            loading="lazy"
                            decoding="async"
                        />
                        <span v-else class="fs-brand__name">{{ brand.name }}</span>
                    </li>
                </ul>
            </div>
        </section>

        <CtaBand
            :title="$t('partners.join_title')"
            :text="$t('partners.join_text')"
            :action-label="$t('partners.join_cta')"
            :show-clubs="false"
        />
    </div>
</template>

<script lang="ts">
import { defineComponent, type PropType } from 'vue';
import EmptyState from '@/components/content/EmptyState.vue';
import CtaBand from '@/components/public/CtaBand.vue';
import PageHead from '@/components/public/PageHead.vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { PagePayload, PartnerItem } from '@/types/content';

export default defineComponent({
    name: 'PartnersPage',
    components: { ArrowIcon, CtaBand, EmptyState, PageHead },
    layout: PublicLayout,
    props: {
        page: { type: Object as PropType<PagePayload>, required: true },
        partners: { type: Array as PropType<PartnerItem[]>, default: () => [] },
    },
    computed: {
        featured(): PartnerItem[] {
            return this.partners.filter((partner) => partner.group !== 'equipment');
        },
        equipment(): PartnerItem[] {
            return this.partners.filter((partner) => partner.group === 'equipment');
        },
        hasDemo(): boolean {
            return this.partners.some((partner) => partner.demo);
        },
    },
    methods: {
        /**
         * Logos of very different proportions get the same visual weight: the width grows
         * with the square root of the aspect ratio, so a long wordmark and a square mark
         * cover about the same area (the CSS sets the base size per context).
         */
        logoStyle(partner: PartnerItem): Record<string, string> {
            const logo = partner.logo;
            const ratio = logo && logo.height > 0 ? logo.width / logo.height : 1;

            return { '--logo-sqrt': Math.sqrt(ratio).toFixed(3) };
        },
        initials(name: string): string {
            return name
                .split(/\s+/)
                .filter(Boolean)
                .slice(0, 2)
                .map((word) => word.charAt(0).toUpperCase())
                .join('');
        },
    },
});
</script>
