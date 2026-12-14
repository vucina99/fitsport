<template>
    <section class="fs-section fs-nlstatus" aria-labelledby="nlstatus-title">
        <div class="container-xxl">
            <div class="fs-nlstatus__card" :class="`fs-nlstatus__card--${state}`">
                <span class="fs-nlstatus__icon" aria-hidden="true">
                    <svg v-if="state === 'confirmed'" viewBox="0 0 28 28" fill="none">
                        <path
                            d="M7 14.5l4.5 4.5L21 9.5"
                            stroke="currentColor"
                            stroke-width="2.4"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>
                    <svg v-else viewBox="0 0 28 28" fill="none">
                        <path
                            d="M4.5 8h19v13h-19z M4.5 8.5l9.5 7 9.5-7"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linejoin="round"
                        />
                    </svg>
                </span>
                <h1 id="nlstatus-title" class="fs-nlstatus__title">{{ $t(`newsletter.pages.${state}_title`) }}</h1>
                <p class="fs-nlstatus__text">{{ $t(`newsletter.pages.${state}_text`) }}</p>

                <div class="fs-nlstatus__actions">
                    <button
                        v-if="state === 'unsubscribe'"
                        type="button"
                        class="fs-btn fs-btn--dark"
                        :disabled="processing"
                        :aria-busy="processing ? 'true' : 'false'"
                        data-testid="newsletter-unsubscribe"
                        @click="unsubscribe"
                    >
                        {{ $t('newsletter.pages.unsubscribe_button') }}
                    </button>
                    <Link :href="$url('news')" :class="state === 'unsubscribe' ? 'fs-btn fs-btn--ghost' : 'fs-btn'">
                        {{ $t('newsletter.pages.to_news') }}
                        <ArrowIcon v-if="state !== 'unsubscribe'" />
                    </Link>
                </div>
            </div>
        </div>
    </section>
</template>

<script lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';

type State = 'confirmed' | 'invalid' | 'unsubscribe' | 'unsubscribed';

/** Landing page for the links in newsletter e-mails: confirm, ask before unsubscribing, done. */
export default defineComponent({
    name: 'NewsletterPage',
    components: { Link, ArrowIcon },
    layout: PublicLayout,
    props: {
        state: { type: String as PropType<State>, required: true },
    },
    data() {
        return { processing: false };
    },
    methods: {
        unsubscribe(): void {
            router.post(
                this.$page.url,
                {},
                {
                    onStart: () => {
                        this.processing = true;
                    },
                    onFinish: () => {
                        this.processing = false;
                    },
                },
            );
        },
    },
});
</script>
