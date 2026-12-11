<template>
    <section class="fs-error fs-errorpage" :class="{ 'fs-errorpage--404': is404 }">
        <div class="container-xxl">
            <div class="fs-errorpage__grid">
                <p v-if="is404" class="fs-display fs-errorpage__code fs-errorpage__code--plate" aria-hidden="true">
                    <span>4</span>
                    <span class="fs-errorpage__plate">
                        <img src="/img/brand/monogram-white-640.webp" alt="" width="640" height="231" />
                    </span>
                    <span>4</span>
                </p>
                <p v-else class="fs-display fs-errorpage__code" aria-hidden="true">{{ status }}</p>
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
                </div>
            </div>

            <nav v-if="is404 && gyms.length" class="fs-errorpage__gyms" aria-labelledby="error-gyms-title">
                <h2 id="error-gyms-title" class="fs-errorpage__links-title">{{ $t('errors.gyms') }}</h2>
                <ul>
                    <li v-for="gym in gyms" :key="gym.slug">
                        <Link :href="gym.href" class="fs-errorpage__gym">
                            <span class="fs-errorpage__gym-brand">Fit Sport</span>
                            <span class="fs-errorpage__gym-name">{{ gym.name }}</span>
                            <span v-if="gym.address" class="fs-errorpage__gym-address">{{ gym.address }}</span>
                            <ArrowIcon class-name="fs-errorpage__gym-arrow" />
                        </Link>
                    </li>
                </ul>
            </nav>

            <nav v-if="is404" class="fs-errorpage__links" :aria-label="$t('errors.shortcuts')">
                <p class="fs-errorpage__links-title">{{ $t('errors.shortcuts') }}</p>
                <ul>
                    <li v-for="key in shortcuts" :key="key">
                        <Link :href="$url(key)">{{ $t(`nav.${key}`) }}</Link>
                    </li>
                </ul>
            </nav>
        </div>
    </section>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent } from 'vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { SiteLocation } from '@/types/models';

export default defineComponent({
    name: 'ErrorPage',
    components: { Link, ArrowIcon },
    layout: PublicLayout,
    props: {
        status: { type: Number, required: true },
    },
    data() {
        return {
            shortcuts: ['one-pass', 'pricing', 'trainings', 'faq'],
        };
    },
    computed: {
        is404(): boolean {
            return this.status === 404;
        },
        /** The three gyms, the most likely place a lost visitor wanted to go. */
        gyms(): SiteLocation[] {
            return this.$page.props.site?.locations ?? [];
        },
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
