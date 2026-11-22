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
                    <div class="fs-footer__reach">
                        <p v-if="site.email" class="fs-footer__mail">
                            <a :href="`mailto:${site.email}`">{{ site.email }}</a>
                        </p>
                        <div v-if="site.sharedHours">
                            <h2>{{ $t('footer.hours') }}</h2>
                            <p class="fs-footer__hours tabular">{{ site.sharedHours }}</p>
                            <p class="fs-footer__note">{{ $t('footer.hours_all') }}</p>
                        </div>
                        <div v-if="site.socials.length">
                            <h2>{{ $t('footer.follow') }}</h2>
                            <SocialLinks />
                        </div>
                    </div>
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
    methods: {
        openCookieSettings(): void {
            openCookieSettings();
        },
    },
});
</script>
