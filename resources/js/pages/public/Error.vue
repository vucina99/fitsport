<template>
    <section class="fs-error fs-errorpage">
        <div class="container-xxl">
            <div class="fs-errorpage__grid">
                <p class="fs-display fs-errorpage__code" aria-hidden="true">{{ status }}</p>
                <div class="fs-errorpage__body">
                    <p class="fs-kicker">{{ $t('errors.code', { status }) }}</p>
                    <h1 class="fs-errorpage__title">{{ title }}</h1>
                    <p class="fs-errorpage__text">{{ text }}</p>
                    <div class="fs-errorpage__actions">
                        <Link :href="$url('home')" class="fs-btn">
                            {{ $t('errors.home') }}
                            <ArrowIcon />
                        </Link>
                        <Link :href="$url('contact')" class="fs-btn fs-btn--ghost">{{ $t('nav.contact') }}</Link>
                    </div>
                    <nav v-if="status === 404" class="fs-errorpage__links" :aria-label="$t('errors.shortcuts')">
                        <p class="fs-errorpage__links-title">{{ $t('errors.shortcuts') }}</p>
                        <ul>
                            <li v-for="key in shortcuts" :key="key">
                                <Link :href="$url(key)">{{ $t(`nav.${key}`) }}</Link>
                            </li>
                        </ul>
                    </nav>
                </div>
            </div>
        </div>
    </section>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent } from 'vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';

export default defineComponent({
    name: 'ErrorPage',
    components: { Link, ArrowIcon },
    layout: PublicLayout,
    props: {
        status: { type: Number, required: true },
    },
    data() {
        return {
            shortcuts: ['locations', 'pricing', 'schedule', 'trainings'],
        };
    },
    computed: {
        title(): string {
            return this.message('title');
        },
        text(): string {
            return this.message('text');
        },
    },
    methods: {
        /** Use the status specific string when the dictionary has one, otherwise the 404 copy. */
        message(part: 'title' | 'text'): string {
            const dict = (this.$page.props.t ?? {}) as Record<string, string>;
            const key = `errors.${this.status}_${part}`;
            return this.$t(key in dict ? key : `errors.404_${part}`);
        },
    },
});
</script>
