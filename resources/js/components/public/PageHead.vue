<template>
    <section class="fs-pagehead">
        <img
            class="fs-headmark"
            src="/img/brand/monogram-negative-1080.webp"
            alt=""
            width="1068"
            height="386"
            aria-hidden="true"
        />
        <div class="container-xxl">
            <nav v-if="crumbs.length" class="fs-crumbs" aria-label="Breadcrumb">
                <ol>
                    <li>
                        <Link :href="$url('home')">{{ $t('nav.home') }}</Link>
                    </li>
                    <li v-for="(crumb, index) in crumbs" :key="index">
                        <Link v-if="crumb.href && index < crumbs.length - 1" :href="crumb.href">{{ crumb.label }}</Link>
                        <span v-else aria-current="page">{{ crumb.label }}</span>
                    </li>
                </ol>
            </nav>
            <p v-if="showKicker" class="fs-kicker">{{ kicker }}</p>
            <h1>
                {{ title }}
                <span v-if="demo" class="fs-demo-badge">{{ $t('demo') }}</span>
            </h1>
            <p v-if="lead" class="lead">{{ lead }}</p>
            <slot />
        </div>
    </section>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';

export interface Crumb {
    label: string;
    href?: string | null;
}

export default defineComponent({
    name: 'PageHead',
    components: { Link },
    props: {
        title: { type: String, required: true },
        lead: { type: String, default: '' },
        kicker: { type: String, default: '' },
        crumbs: { type: Array as PropType<Crumb[]>, default: () => [] },
        demo: { type: Boolean, default: false },
    },
    computed: {
        showKicker(): boolean {
            // An eyebrow that only repeats the heading adds noise, so it is dropped.
            const kicker = this.kicker.trim().toLocaleLowerCase();
            return kicker !== '' && kicker !== this.title.trim().toLocaleLowerCase();
        },
    },
});
</script>
