<template>
    <div>
        <PageHead
            :title="page.title"
            :lead="page.lead || ''"
            :kicker="$t('nav.contact')"
            :crumbs="[{ label: page.title }]"
        />

        <section class="fs-section">
            <div class="container-xxl">
                <div class="fs-contact">
                    <div class="fs-contact__intro">
                        <h2>{{ $t('contact.facts_title') }}</h2>
                        <div v-if="page.body" class="fs-prose fs-contact__lead" v-html="page.body"></div>
                        <p v-else>{{ $t('contact.intro') }}</p>
                        <ul class="fs-ways">
                            <li v-if="site.phone && site.phoneHref">
                                <a :href="site.phoneHref" class="fs-way">
                                    <span class="fs-way__icon" aria-hidden="true">
                                        <svg
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.6"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                        >
                                            <path
                                                d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"
                                            />
                                        </svg>
                                    </span>
                                    <span>
                                        <small>{{ $t('drawer.call_us') }}</small>
                                        <strong>{{ site.phone }}</strong>
                                    </span>
                                    <ArrowIcon class-name="fs-way__arrow" />
                                </a>
                            </li>
                            <li v-if="site.email">
                                <a :href="`mailto:${site.email}`" class="fs-way">
                                    <span class="fs-way__icon" aria-hidden="true">
                                        <svg
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.6"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                        >
                                            <rect x="2" y="4" width="20" height="16" rx="2" />
                                            <path d="m22 7-10 6L2 7" />
                                        </svg>
                                    </span>
                                    <span>
                                        <small>{{ $t('drawer.write_us') }}</small>
                                        <strong>{{ site.email }}</strong>
                                    </span>
                                    <ArrowIcon class-name="fs-way__arrow" />
                                </a>
                            </li>
                            <li v-if="primary">
                                <Link :href="primary.href" class="fs-way">
                                    <span class="fs-way__icon" aria-hidden="true">
                                        <svg
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.6"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                        >
                                            <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z" />
                                            <circle cx="12" cy="10" r="3" />
                                        </svg>
                                    </span>
                                    <span>
                                        <small
                                            >{{ $t('drawer.visit')
                                            }}<template v-if="primary.hoursSummary">
                                                · {{ primary.hoursSummary }}</template
                                            ></small
                                        >
                                        <strong>{{ primary.address || primary.name }}</strong>
                                    </span>
                                    <ArrowIcon class-name="fs-way__arrow" />
                                </Link>
                            </li>
                        </ul>
                        <div class="mt-4">
                            <Link :href="$url('feedback')" class="fs-link-arrow">
                                {{ $t('nav.feedback') }}
                                <ArrowIcon class-name="" />
                            </Link>
                        </div>
                    </div>
                    <div class="fs-panel">
                        <h2 class="h3 mb-2">{{ $t('contact.form_title') }}</h2>
                        <p class="text-soft mb-4">{{ $t('contact.form_intro') }}</p>
                        <ContactForm :action="$url('contact')" :locations="locations" uid="contact" />
                    </div>
                </div>
            </div>
        </section>
    </div>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import ContactForm from '@/components/public/ContactForm.vue';
import PageHead from '@/components/public/PageHead.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { LocationDetail, LocationOption, PagePayload } from '@/types/content';
import type { SiteInfo } from '@/types/models';

export default defineComponent({
    name: 'ContactPage',
    components: { Link, ArrowIcon, ContactForm, PageHead },
    layout: PublicLayout,
    props: {
        page: { type: Object as PropType<PagePayload>, required: true },
        locations: { type: Array as PropType<LocationOption[]>, default: () => [] },
        primary: { type: Object as PropType<LocationDetail | null>, default: null },
    },
    computed: {
        site(): SiteInfo {
            return this.$page.props.site;
        },
    },
});
</script>
