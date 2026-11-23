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
                <div class="fs-contact fs-contact--form-first">
                    <div class="fs-panel">
                        <h2 class="fs-contact__formtitle">{{ $t('contact.form_title') }}</h2>
                        <p class="text-soft mb-4">{{ $t('contact.form_intro') }}</p>
                        <ContactForm :action="$url('contact')" :locations="locations" uid="contact" />
                    </div>
                    <aside class="fs-contact__intro" aria-labelledby="contact-side-title">
                        <h2 id="contact-side-title">{{ $t('contact.clubs_title') }}</h2>
                        <div v-if="page.body" class="fs-prose fs-contact__lead" v-html="page.body"></div>
                        <p v-else>{{ $t('contact.intro') }}</p>
                        <ClubList variant="light" />
                        <div class="fs-contact__facts">
                            <div v-if="site.sharedHours" class="fs-way">
                                <span class="fs-way__icon" aria-hidden="true">
                                    <FaIcon :icon="clockIcon" />
                                </span>
                                <span>
                                    <small>{{ $t('footer.hours') }} · {{ $t('footer.hours_all') }}</small>
                                    <strong class="tabular">{{ site.sharedHours }}</strong>
                                </span>
                            </div>
                            <a v-if="site.email" :href="`mailto:${site.email}`" class="fs-way">
                                <span class="fs-way__icon" aria-hidden="true">
                                    <FaIcon :icon="mailIcon" />
                                </span>
                                <span>
                                    <small>{{ $t('contact.general_title') }}</small>
                                    <strong>{{ site.email }}</strong>
                                </span>
                                <ArrowIcon class-name="fs-way__arrow" />
                            </a>
                        </div>
                        <div v-if="site.socials.length" class="fs-contact__social">
                            <h3>{{ $t('footer.follow') }}</h3>
                            <SocialLinks variant="light" />
                        </div>
                        <div class="mt-4">
                            <Link :href="$url('feedback')" class="fs-link-arrow">
                                {{ $t('nav.feedback') }}
                                <ArrowIcon class-name="" />
                            </Link>
                        </div>
                    </aside>
                </div>
            </div>
        </section>
    </div>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { faClock, faEnvelope } from '@fortawesome/free-regular-svg-icons';
import { defineComponent, type PropType } from 'vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import ClubList from '@/components/public/ClubList.vue';
import SocialLinks from '@/components/public/SocialLinks.vue';
import FaIcon from '@/components/ui/FaIcon.vue';
import ContactForm from '@/components/public/ContactForm.vue';
import PageHead from '@/components/public/PageHead.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { LocationDetail, LocationOption, PagePayload } from '@/types/content';
import type { SiteInfo } from '@/types/models';

export default defineComponent({
    name: 'ContactPage',
    components: { Link, ArrowIcon, ClubList, ContactForm, FaIcon, PageHead, SocialLinks },
    layout: PublicLayout,
    props: {
        page: { type: Object as PropType<PagePayload>, required: true },
        locations: { type: Array as PropType<LocationOption[]>, default: () => [] },
        primary: { type: Object as PropType<LocationDetail | null>, default: null },
    },
    data() {
        return { clockIcon: faClock, mailIcon: faEnvelope };
    },
    computed: {
        site(): SiteInfo {
            return this.$page.props.site;
        },
    },
});
</script>
