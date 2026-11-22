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
                        <h2>{{ $t('contact.clubs_title') }}</h2>
                        <div v-if="page.body" class="fs-prose fs-contact__lead" v-html="page.body"></div>
                        <p v-else>{{ $t('contact.intro') }}</p>
                        <ClubList variant="light" />
                        <a v-if="site.email" :href="`mailto:${site.email}`" class="fs-way mt-3">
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
                                <small>{{ $t('contact.general_title') }}</small>
                                <strong>{{ site.email }}</strong>
                            </span>
                            <ArrowIcon class-name="fs-way__arrow" />
                        </a>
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
import ClubList from '@/components/public/ClubList.vue';
import ContactForm from '@/components/public/ContactForm.vue';
import PageHead from '@/components/public/PageHead.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { LocationDetail, LocationOption, PagePayload } from '@/types/content';
import type { SiteInfo } from '@/types/models';

export default defineComponent({
    name: 'ContactPage',
    components: { Link, ArrowIcon, ClubList, ContactForm, PageHead },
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
