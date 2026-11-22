<template>
    <div class="fs-asidecta" :class="`fs-asidecta--${tone}`">
        <component :is="headingTag" class="fs-asidecta__title">{{ title }}</component>
        <p v-if="text" class="fs-asidecta__text">{{ text }}</p>
        <slot />
        <div v-if="actions.length" class="fs-asidecta__actions">
            <Link
                v-for="(action, index) in actions"
                :key="action.href + index"
                :href="action.href"
                class="fs-btn"
                :class="index === 0 ? primaryClass : 'fs-btn--ghost'"
            >
                {{ action.label }}
                <ArrowIcon v-if="index === 0" />
            </Link>
        </div>
        <ul v-if="showContact && (clubPhones.length || site.email)" class="fs-asidecta__contact">
            <li v-for="club in clubPhones" :key="club.slug">
                <span>Fit Sport {{ club.name }}</span>
                <a :href="club.phoneHref ?? undefined">{{ club.phone }}</a>
            </li>
            <li v-if="site.email">
                <span>{{ $t('locations.email') }}</span>
                <a :href="`mailto:${site.email}`">{{ site.email }}</a>
            </li>
        </ul>
    </div>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import type { SiteInfo, SiteLocation } from '@/types/models';

export interface AsideAction {
    label: string;
    href: string;
}

/** Call-to-action panel for page asides: title, short text, internal links and club contacts. */
export default defineComponent({
    name: 'AsideCta',
    components: { Link, ArrowIcon },
    props: {
        title: { type: String, required: true },
        text: { type: String, default: '' },
        tone: { type: String as PropType<'dark' | 'orange' | 'paper'>, default: 'dark' },
        actions: { type: Array as PropType<AsideAction[]>, default: () => [] },
        showContact: { type: Boolean, default: true },
        headingTag: { type: String as PropType<'h2' | 'h3' | 'p'>, default: 'h2' },
    },
    computed: {
        site(): SiteInfo {
            return this.$page.props.site;
        },
        /** Each club has its own line, so every published phone is listed. */
        clubPhones(): SiteLocation[] {
            return (this.site.locations ?? []).filter((club) => club.phone && club.phoneHref);
        },
        primaryClass(): string {
            return this.tone === 'orange' ? 'fs-btn--dark' : '';
        },
    },
});
</script>
