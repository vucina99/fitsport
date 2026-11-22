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
                    <div>
                        <h2 class="h3 mb-4">{{ $t('contact.facts_title') }}</h2>
                        <dl class="fs-contact__facts">
                            <div v-if="site.phone && site.phoneHref">
                                <dt>{{ $t('locations.phone') }}</dt>
                                <dd>
                                    <a :href="site.phoneHref">{{ site.phone }}</a>
                                </dd>
                            </div>
                            <div v-if="site.email">
                                <dt>{{ $t('locations.email') }}</dt>
                                <dd>
                                    <a :href="`mailto:${site.email}`">{{ site.email }}</a>
                                </dd>
                            </div>
                            <div v-if="primary?.address">
                                <dt>{{ $t('locations.address') }}</dt>
                                <dd>
                                    {{ primary.address }}
                                    <Link :href="primary.href" class="fs-link-arrow d-flex mt-1 small">
                                        {{ primary.name }}
                                        <ArrowIcon class-name="" />
                                    </Link>
                                </dd>
                            </div>
                        </dl>
                        <div v-if="primary?.hours.length" class="mt-5">
                            <h2 class="h5 mb-3">{{ $t('locations.hours') }}</h2>
                            <HoursTable :hours="primary.hours" />
                        </div>
                        <div v-if="page.body" class="fs-prose mt-5" v-html="page.body"></div>
                        <p class="mt-5">
                            <Link :href="$url('feedback')" class="fs-link-arrow">
                                {{ $t('nav.feedback') }}
                                <ArrowIcon class-name="" />
                            </Link>
                        </p>
                    </div>
                    <div class="fs-panel">
                        <h2 class="h3 mb-4">{{ $t('contact.form_title') }}</h2>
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
import HoursTable from '@/components/public/HoursTable.vue';
import PageHead from '@/components/public/PageHead.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { LocationDetail, LocationOption, PagePayload } from '@/types/content';
import type { SiteInfo } from '@/types/models';

export default defineComponent({
    name: 'ContactPage',
    components: { Link, ArrowIcon, ContactForm, HoursTable, PageHead },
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
