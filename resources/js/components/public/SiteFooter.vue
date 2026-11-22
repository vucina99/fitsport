<template>
    <footer class="fs-footer">
        <div class="container-xxl">
            <div class="fs-footer__top">
                <div class="fs-footer__brand">
                    <img
                        src="/img/brand/logo-white-400.webp"
                        alt="Fit Sport, Health and Fitness Club"
                        width="190"
                        height="73"
                        loading="lazy"
                    />
                    <p>{{ $t('footer.tagline') }}</p>
                </div>
                <nav :aria-label="$t('footer.explore')">
                    <h2>{{ $t('footer.explore') }}</h2>
                    <ul>
                        <li v-for="key in exploreKeys" :key="key">
                            <Link :href="$url(key)">{{ $t(`nav.${key}`) }}</Link>
                        </li>
                    </ul>
                </nav>
                <nav :aria-label="$t('footer.training')">
                    <h2>{{ $t('footer.training') }}</h2>
                    <ul>
                        <li v-for="key in trainingKeys" :key="key">
                            <Link :href="$url(key)">{{ $t(`nav.${key}`) }}</Link>
                        </li>
                    </ul>
                </nav>
                <div>
                    <h2>{{ $t('footer.contact') }}</h2>
                    <address>
                        <span v-if="site.address" class="d-block mb-2">{{ site.address }}</span>
                        <span v-if="site.hoursSummary" class="d-block mb-2 tabular">{{ site.hoursSummary }}</span>
                        <a v-if="site.phone && site.phoneHref" :href="site.phoneHref" class="d-block mb-1">{{
                            site.phone
                        }}</a>
                        <a v-if="site.email" :href="`mailto:${site.email}`" class="d-block">{{ site.email }}</a>
                    </address>
                    <template v-if="site.socials.length">
                        <h2 class="mt-4">{{ $t('footer.follow') }}</h2>
                        <ul>
                            <li v-for="social in site.socials" :key="social.key">
                                <a :href="social.href" rel="noopener" target="_blank">{{ social.label }}</a>
                            </li>
                        </ul>
                    </template>
                </div>
            </div>
            <div class="fs-footer__bottom">
                <span>&copy; {{ year }} {{ site.name }}. {{ $t('footer.rights') }}</span>
                <ul :aria-label="$t('footer.legal')">
                    <li>
                        <Link :href="$url('privacy')">{{ $t('nav.privacy') }}</Link>
                    </li>
                    <li>
                        <Link :href="$url('cookies')">{{ $t('nav.cookies') }}</Link>
                    </li>
                    <li>
                        <Link :href="$url('terms')">{{ $t('nav.terms') }}</Link>
                    </li>
                </ul>
            </div>
        </div>
        <span class="fs-footer__wordmark" aria-hidden="true">FIT SPORT</span>
    </footer>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent } from 'vue';
import type { SiteInfo } from '@/types/models';

export default defineComponent({
    name: 'SiteFooter',
    components: { Link },
    data() {
        return {
            exploreKeys: ['about', 'locations', 'equipment', 'gallery', 'corporate', 'partners', 'news'],
            trainingKeys: ['trainings', 'schedule', 'pricing', 'faq', 'contact', 'feedback'],
        };
    },
    computed: {
        site(): SiteInfo {
            return this.$page.props.site;
        },
        year(): number {
            return new Date().getFullYear();
        },
    },
});
</script>
