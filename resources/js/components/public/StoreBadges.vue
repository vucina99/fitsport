<template>
    <ul v-if="stores.length" class="fs-stores" :class="{ 'fs-stores--night': night }">
        <li v-for="store in stores" :key="store.key">
            <a
                :href="store.href"
                class="fs-store"
                target="_blank"
                rel="noopener"
                :aria-label="store.label"
                :data-store="store.key"
            >
                <FaIcon :icon="store.icon" class-name="fs-store__logo" />
                <span class="fs-store__text">
                    <small>{{ store.small }}</small>
                    <strong>{{ store.name }}</strong>
                </span>
            </a>
        </li>
    </ul>
</template>

<script lang="ts">
import { faApple, faGooglePlay, type IconDefinition } from '@fortawesome/free-brands-svg-icons';
import { defineComponent } from 'vue';
import FaIcon from '@/components/ui/FaIcon.vue';
import type { SiteApp } from '@/types/models';

interface StoreLink {
    key: 'ios' | 'android';
    href: string;
    icon: IconDefinition;
    small: string;
    name: string;
    label: string;
}

/**
 * App Store and Google Play badges for the GoFitness app, from site.app. A store
 * without a link is left out. Used by the app dialog and the One Pass page.
 */
export default defineComponent({
    name: 'StoreBadges',
    components: { FaIcon },
    props: {
        /** On a dark ground the black badges get a light outline. */
        night: { type: Boolean, default: false },
    },
    computed: {
        stores(): StoreLink[] {
            const app = this.$page.props.site?.app as SiteApp | undefined;
            const stores: StoreLink[] = [];
            if (app?.ios) {
                stores.push({
                    key: 'ios',
                    href: app.ios,
                    icon: faApple,
                    small: this.$t('app.ios_small'),
                    name: this.$t('app.ios'),
                    label: this.$t('app.ios_label'),
                });
            }
            if (app?.android) {
                stores.push({
                    key: 'android',
                    href: app.android,
                    icon: faGooglePlay,
                    small: this.$t('app.android_small'),
                    name: this.$t('app.android'),
                    label: this.$t('app.android_label'),
                });
            }
            return stores;
        },
    },
});
</script>
