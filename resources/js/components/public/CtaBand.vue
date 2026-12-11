<template>
    <section class="fs-ctaband" aria-labelledby="cta-title">
        <div class="container-xxl fs-ctaband__inner">
            <div class="fs-ctaband__copy">
                <h2 id="cta-title">{{ title || $t('home.cta_title') }}</h2>
                <p>{{ text || $t('home.cta_text') }}</p>
            </div>
            <div class="fs-ctaband__actions">
                <Link :href="actionHref || $url('contact')" class="fs-btn fs-ctaband__primary">
                    {{ actionLabel || $t('home.cta_button') }}
                    <ArrowIcon />
                </Link>
                <a v-if="showClubs && isDialLink" :href="secondaryHref" class="fs-btn fs-ctaband__ghost">{{
                    secondaryLabel
                }}</a>
                <Link
                    v-else-if="showClubs"
                    :href="secondaryHref || $url('locations')"
                    class="fs-btn fs-ctaband__ghost"
                    >{{ secondaryLabel || $t('locations.all_clubs') }}</Link
                >
            </div>
        </div>
    </section>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent } from 'vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';

/** Compact closing call to action before the footer: copy on the left, actions on the right. */
export default defineComponent({
    name: 'CtaBand',
    components: { Link, ArrowIcon },
    props: {
        title: { type: String, default: '' },
        text: { type: String, default: '' },
        /** Primary button; defaults to booking a trial session through the contact page. */
        actionLabel: { type: String, default: '' },
        actionHref: { type: String, default: '' },
        showClubs: { type: Boolean, default: true },
        /** Second button; defaults to the list of clubs. */
        secondaryLabel: { type: String, default: '' },
        secondaryHref: { type: String, default: '' },
    },
    computed: {
        /** tel: and mailto: are plain links, not Inertia page visits. */
        isDialLink(): boolean {
            return /^(tel|mailto):/.test(this.secondaryHref);
        },
    },
});
</script>
