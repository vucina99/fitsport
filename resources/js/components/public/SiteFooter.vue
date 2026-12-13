<template>
    <footer class="fs-footer">
        <div class="container-xxl">
            <div class="fs-footer__top">
                <div class="fs-footer__brand">
                    <img src="/img/brand/logo-white-400.webp" alt="Fit Sport" width="190" height="73" loading="lazy" />
                    <p>{{ $t('footer.tagline') }}</p>
                    <ul class="fs-footer__reach pt-2">
                        <li v-if="site.email" class="fs-footer__mail">
                            <a :href="`mailto:${site.email}`">{{ site.email }}</a>
                        </li>
                        <li v-if="site.sharedHours" class="fs-footer__hours tabular">
                            <span class="visually-hidden">{{ $t('footer.hours') }}: </span>{{ site.sharedHours }}
                        </li>
                        <li v-if="site.socials.length" class="pt-4">
                            <SocialLinks />
                        </li>
                    </ul>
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
                    <ClubList />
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
                        <button type="button" class="fs-linkbtn" aria-haspopup="dialog" @click="openCookieSettings">
                            {{ $t('consent.open_settings') }}
                        </button>
                    </li>
                </ul>
                <p class="fs-footer__credit">
                    {{ $t('footer.credit') }}
                    <a href="https://vugagency.com">VUG Digital Agency</a>
                </p>
            </div>
        </div>
    </footer>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent } from 'vue';
import { openCookieSettings } from '@/lib/consent';
import ClubList from './ClubList.vue';
import SocialLinks from './SocialLinks.vue';
import type { SiteInfo } from '@/types/models';

export default defineComponent({
    name: 'SiteFooter',
    components: { Link, ClubList, SocialLinks },
    data() {
        return {
            exploreKeys: ['about', 'locations', 'equipment', 'gallery', 'corporate', 'partners', 'news'],
            trainingKeys: ['one-pass', 'trainings', 'schedule', 'pricing', 'faq', 'contact', 'feedback'],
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
    methods: {
        openCookieSettings(): void {
            openCookieSettings();
        },
    },
});
</script>
