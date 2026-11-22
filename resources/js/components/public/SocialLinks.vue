<template>
    <ul v-if="links.length" class="fs-socials" :class="`fs-socials--${variant}`">
        <li v-for="link in links" :key="link.key">
            <a
                :href="link.href ?? '#'"
                :rel="link.href ? 'noopener' : undefined"
                :target="link.href ? '_blank' : undefined"
                :aria-label="link.href ? $t('social_open', { name: link.label }) : link.label"
                :title="link.label"
                :tabindex="tabindex"
                :data-placeholder="link.href ? undefined : 'true'"
            >
                <FaIcon :icon="link.icon" />
            </a>
        </li>
    </ul>
</template>

<script lang="ts">
import type { IconDefinition } from '@fortawesome/free-brands-svg-icons';
import { faFacebookF, faInstagram, faTiktok } from '@fortawesome/free-brands-svg-icons';
import { defineComponent, type PropType } from 'vue';
import FaIcon from '@/components/ui/FaIcon.vue';
import type { SiteInfo } from '@/types/models';

const ICONS: Record<string, IconDefinition> = {
    instagram: faInstagram,
    facebook: faFacebookF,
    tiktok: faTiktok,
};

/** Social profiles from the site settings, shown as icon buttons. Unknown networks are skipped. */
export default defineComponent({
    name: 'SocialLinks',
    components: { FaIcon },
    props: {
        variant: { type: String as PropType<'dark' | 'light'>, default: 'dark' },
        tabindex: { type: Number as PropType<number | undefined>, default: undefined },
    },
    computed: {
        links(): { key: string; label: string; href: string | null; icon: IconDefinition }[] {
            const site = this.$page.props.site as SiteInfo;
            return (site?.socials ?? []).flatMap((social) => {
                const icon = ICONS[social.key];
                return icon ? [{ ...social, icon }] : [];
            });
        },
    },
});
</script>
