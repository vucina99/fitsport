<template>
    <div>
        <PageHead
            :title="page.title"
            :lead="page.lead || ''"
            :kicker="$t('nav.feedback')"
            :crumbs="[{ label: page.title }]"
        />

        <section class="fs-section">
            <div class="container-xxl">
                <div class="fs-contact">
                    <div>
                        <h2 class="h3 mb-3">{{ $t('feedback.form_title') }}</h2>
                        <p class="lead text-soft">{{ $t('feedback.intro') }}</p>
                        <div v-if="page.body" class="fs-prose mt-4" v-html="page.body"></div>
                        <p class="fs-note fs-note--accent mt-4">{{ $t('feedback.privacy') }}</p>
                    </div>
                    <div class="fs-panel">
                        <ContactForm
                            :action="$url('feedback')"
                            mode="feedback"
                            :locations="locations"
                            :types="types"
                            uid="fb"
                        />
                    </div>
                </div>
            </div>
        </section>
    </div>
</template>

<script lang="ts">
import { defineComponent, type PropType } from 'vue';
import ContactForm from '@/components/public/ContactForm.vue';
import PageHead from '@/components/public/PageHead.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { LocationOption, PagePayload } from '@/types/content';

export default defineComponent({
    name: 'FeedbackPage',
    components: { ContactForm, PageHead },
    layout: PublicLayout,
    props: {
        page: { type: Object as PropType<PagePayload>, required: true },
        locations: { type: Array as PropType<LocationOption[]>, default: () => [] },
        types: { type: Array as PropType<{ value: string; label: string }[]>, default: () => [] },
    },
});
</script>
