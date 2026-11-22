<template>
    <section class="fs-ctaband">
        <div class="container-xxl">
            <div class="row align-items-end g-4">
                <div class="col-lg-8">
                    <h2>{{ title || $t('home.cta_title') }}</h2>
                    <p class="mb-0">{{ text || $t('home.cta_text') }}</p>
                </div>
                <div class="col-lg-4 d-flex flex-wrap gap-3 justify-content-lg-end">
                    <Link :href="$url('contact')" class="fs-btn fs-btn--dark">
                        {{ $t('home.cta_button') }}
                        <ArrowIcon />
                    </Link>
                    <a v-if="site.phoneHref" :href="site.phoneHref" class="fs-btn fs-btn--ghost">{{ site.phone }}</a>
                </div>
            </div>
        </div>
    </section>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent } from 'vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import type { SiteInfo } from '@/types/models';

export default defineComponent({
    name: 'CtaBand',
    components: { Link, ArrowIcon },
    props: {
        title: { type: String, default: '' },
        text: { type: String, default: '' },
    },
    computed: {
        site(): SiteInfo {
            return this.$page.props.site;
        },
    },
});
</script>
