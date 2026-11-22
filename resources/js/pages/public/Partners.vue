<template>
    <div>
        <PageHead
            class="fs-pagehead--content"
            :title="page.title"
            :lead="page.lead || ''"
            :crumbs="[{ label: page.title }]"
        />

        <section class="fs-section fs-section--tight">
            <div class="container-xxl">
                <div v-if="page.body" class="fs-prose fs-partners-intro" v-html="page.body"></div>
                <p v-if="hasDemo" class="fs-note fs-content-note" role="note">{{ $t('partners.demo_note') }}</p>

                <ol v-if="partners.length" class="fs-partners">
                    <li v-for="(partner, index) in partners" :key="partner.id" class="fs-partner">
                        <div class="fs-partner__mark" aria-hidden="true">
                            <img
                                v-if="partner.logo"
                                :src="partner.logo.src"
                                :srcset="partner.logo.srcset || undefined"
                                sizes="160px"
                                alt=""
                                :width="partner.logo.width || undefined"
                                :height="partner.logo.height || undefined"
                                loading="lazy"
                                decoding="async"
                            />
                            <span v-else class="fs-partner__initials">{{ initials(partner.name) }}</span>
                        </div>
                        <div class="fs-partner__body">
                            <span class="fs-partner__index" aria-hidden="true">{{ pad(index + 1) }}</span>
                            <h2 class="fs-partner__name">
                                {{ partner.name }}
                                <span v-if="partner.demo" class="fs-demo-badge">{{ $t('demo') }}</span>
                            </h2>
                            <p v-if="partner.description" class="fs-partner__text">{{ partner.description }}</p>
                        </div>
                        <div class="fs-partner__offer">
                            <p v-if="partner.benefit" class="fs-partner__benefit">
                                <span class="fs-partner__benefit-label">{{ $t('partners.benefit') }}</span>
                                {{ partner.benefit }}
                            </p>
                            <a
                                v-if="partner.url"
                                :href="partner.url"
                                class="fs-link-arrow"
                                target="_blank"
                                rel="sponsored noopener"
                            >
                                {{ $t('partners.visit') }}
                                <span class="visually-hidden">{{ partner.name }}, {{ $t('opens_new_tab') }}</span>
                                <ArrowIcon class-name="" />
                            </a>
                        </div>
                    </li>
                </ol>
                <EmptyState v-else :text="$t('partners.empty')" variant="lanes" tone="dark" />

                <div class="fs-partners-join">
                    <div>
                        <h2 class="fs-partners-join__title">{{ $t('partners.join_title') }}</h2>
                        <p class="mb-0">{{ $t('partners.join_text') }}</p>
                    </div>
                    <Link :href="$url('contact')" class="fs-btn">
                        {{ $t('partners.join_cta') }}
                        <ArrowIcon />
                    </Link>
                </div>
            </div>
        </section>
    </div>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import EmptyState from '@/components/content/EmptyState.vue';
import { pad } from '@/components/content/content-utils';
import PageHead from '@/components/public/PageHead.vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { PagePayload, PartnerItem } from '@/types/content';

export default defineComponent({
    name: 'PartnersPage',
    components: { Link, ArrowIcon, EmptyState, PageHead },
    layout: PublicLayout,
    props: {
        page: { type: Object as PropType<PagePayload>, required: true },
        partners: { type: Array as PropType<PartnerItem[]>, default: () => [] },
    },
    computed: {
        hasDemo(): boolean {
            return this.partners.some((partner) => partner.demo);
        },
    },
    methods: {
        pad,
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
