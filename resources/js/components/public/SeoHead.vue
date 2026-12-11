<template>
    <Head v-if="seo">
        <title>{{ seo.title }}</title>
        <meta head-key="description" name="description" :content="seo.description" />
        <meta head-key="robots" name="robots" :content="seo.robots" />
        <link v-if="seo.canonical" head-key="canonical" rel="canonical" :href="seo.canonical" />
        <link
            v-for="alternate in seo.alternates"
            :key="alternate.hreflang"
            :head-key="`alt-${alternate.hreflang}`"
            rel="alternate"
            :hreflang="alternate.hreflang"
            :href="alternate.href"
        />
        <meta head-key="og-type" property="og:type" :content="seo.ogType" />
        <meta head-key="og-title" property="og:title" :content="seo.title" />
        <meta head-key="og-description" property="og:description" :content="seo.description" />
        <meta v-if="seo.canonical" head-key="og-url" property="og:url" :content="seo.canonical" />
        <meta v-if="seo.ogImage" head-key="og-image" property="og:image" :content="seo.ogImage" />
        <meta v-if="seo.ogImage" head-key="twitter-card" name="twitter:card" content="summary_large_image" />
        <meta head-key="og-site-name" property="og:site_name" :content="seo.siteName" />
        <meta head-key="og-locale" property="og:locale" :content="ogLocale" />
        <meta
            v-if="seo.alternates.length"
            head-key="og-locale-alternate"
            property="og:locale:alternate"
            :content="ogLocaleAlternate"
        />
        <component
            :is="'script'"
            v-for="(json, index) in jsonLd"
            :key="`jsonld-${index}`"
            :head-key="`jsonld-${index}`"
            type="application/ld+json"
            >{{ json }}</component
        >
    </Head>
</template>

<script lang="ts">
import { Head } from '@inertiajs/vue3';
import { defineComponent } from 'vue';
import type { SeoData } from '@/types/models';

/**
 * Mirrors the server-rendered SEO head (resources/views/app.blade.php) so titles,
 * canonicals and hreflang stay correct after client-side navigation.
 * The head-key values must match the data-inertia keys in the Blade view.
 */
export default defineComponent({
    name: 'SeoHead',
    components: { Head },
    computed: {
        seo(): SeoData | undefined {
            return this.$page.props.seo;
        },
        /** Serialized as text children: Inertia's head renderer passes them through unescaped. */
        jsonLd(): string[] {
            return (this.seo?.jsonLd ?? []).map((schema) => JSON.stringify(schema).replace(/</g, '\\u003c'));
        },
        ogLocale(): string {
            return this.$page.props.locale === 'en' ? 'en_US' : 'sr_RS';
        },
        ogLocaleAlternate(): string {
            return this.$page.props.locale === 'en' ? 'sr_RS' : 'en_US';
        },
    },
});
</script>
