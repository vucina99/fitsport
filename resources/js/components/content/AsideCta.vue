<template>
    <div class="fs-asidecta" :class="`fs-asidecta--${tone}`">
        <span class="fs-track fs-asidecta__track" aria-hidden="true"><span></span><span></span><span></span></span>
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
        <ul v-if="showContact && (site.phoneHref || site.email)" class="fs-asidecta__contact">
            <li v-if="site.phoneHref">
                <span>{{ $t('locations.phone') }}</span>
                <a :href="site.phoneHref">{{ site.phone }}</a>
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
import type { SiteInfo } from '@/types/models';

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
        primaryClass(): string {
            return this.tone === 'orange' ? 'fs-btn--dark' : '';
        },
    },
});
</script>
