<template>
    <div class="fs-lang" :class="extraClass" role="group" :aria-label="$t('language')">
        <template v-for="option in options" :key="option.locale">
            <span v-if="option.current" aria-current="true" :lang="option.lang">{{ option.label }}</span>
            <a
                v-else-if="option.href"
                :href="option.href"
                :hreflang="option.lang"
                :lang="option.lang"
                :aria-label="option.aria"
                >{{ option.label }}</a
            >
        </template>
    </div>
</template>

<script lang="ts">
import { defineComponent } from 'vue';
import type { Locale } from '@/types/models';

interface Option {
    locale: Locale;
    label: string;
    lang: string;
    href: string | null;
    current: boolean;
    aria: string;
}

/**
 * Switches to the equivalent page in the other language. Uses a full page load on
 * purpose so the server renders the new locale's head and dictionary.
 */
export default defineComponent({
    name: 'LanguageSwitch',
    props: {
        extraClass: { type: String, default: '' },
    },
    computed: {
        options(): Option[] {
            const current = this.$page.props.locale;
            const alternates = this.$page.props.alternates ?? {};
            return (['sr', 'en'] as Locale[]).map((locale) => ({
                locale,
                label: locale.toUpperCase(),
                lang: locale === 'sr' ? 'sr-Latn' : 'en',
                href: alternates[locale] ?? null,
                current: locale === current,
                aria: locale === 'sr' ? 'Srpski' : 'English',
            }));
        },
    },
});
</script>
