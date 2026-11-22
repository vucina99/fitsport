<template>
    <div>
        <PageHead
            class="fs-pagehead--content"
            :title="page.title"
            :lead="page.lead || ''"
            :crumbs="[{ label: page.title }]"
        />

        <section class="fs-section fs-section--tight">
            <div class="container-xxl">
                <div v-if="page.legalDraft" class="fs-legal-draft" role="note">
                    <strong class="fs-legal-draft__label">{{ $t('legal.draft_label') }}</strong>
                    <p class="mb-0">{{ $t('draft_banner') }}</p>
                </div>

                <div class="fs-legal" :class="{ 'fs-legal--toc': toc.length > 1 }">
                    <nav v-if="toc.length > 1" class="fs-legal__toc" :aria-labelledby="'legal-toc-title'">
                        <div class="fs-sticky">
                            <p id="legal-toc-title" class="fs-legal__toc-title">{{ $t('legal.toc') }}</p>
                            <ol>
                                <li v-for="heading in toc" :key="heading.id">
                                    <a :href="`#${heading.id}`">{{ heading.text }}</a>
                                </li>
                            </ol>
                        </div>
                    </nav>
                    <div v-if="page.body" class="fs-prose fs-legal__body" v-html="anchored.html"></div>
                    <EmptyState v-else :text="$t('content.pending')" variant="grid" tone="ink" />
                </div>
            </div>
        </section>
    </div>
</template>

<script lang="ts">
import { defineComponent, type PropType } from 'vue';
import EmptyState from '@/components/content/EmptyState.vue';
import { anchorHeadings, type Heading } from '@/components/content/content-utils';
import PageHead from '@/components/public/PageHead.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { PagePayload } from '@/types/content';

/** Privacy and cookie policies. Drafts awaiting legal review carry a visible notice. */
export default defineComponent({
    name: 'LegalPage',
    components: { EmptyState, PageHead },
    layout: PublicLayout,
    props: {
        page: { type: Object as PropType<PagePayload>, required: true },
    },
    computed: {
        anchored(): { html: string; headings: Heading[] } {
            return anchorHeadings(this.page.body ?? '');
        },
        toc(): Heading[] {
            return this.anchored.headings;
        },
    },
});
</script>
