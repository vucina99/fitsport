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
                <div class="fs-faqpage">
                    <div class="fs-faqpage__main">
                        <div v-if="page.body" class="fs-prose fs-faqpage__intro" v-html="page.body"></div>

                        <nav v-if="showGroups" class="fs-faqpage__topics" :aria-label="$t('faq.topics')">
                            <ul>
                                <li v-for="group in groups" :key="group.id">
                                    <a :href="`#${group.id}`">
                                        {{ group.label }}
                                        <span class="fs-faqpage__topic-count">{{ group.items.length }}</span>
                                    </a>
                                </li>
                            </ul>
                        </nav>

                        <template v-if="faqs.length">
                            <h2 v-if="!showGroups" class="visually-hidden">{{ $t('faq.list_title') }}</h2>
                            <section
                                v-for="(group, groupIndex) in groups"
                                :id="group.id"
                                :key="group.id"
                                class="fs-faqgroup"
                                :aria-labelledby="showGroups ? `${group.id}-title` : undefined"
                            >
                                <h2 v-if="showGroups" :id="`${group.id}-title`" class="fs-faqgroup__title">
                                    <span class="fs-faqgroup__num" aria-hidden="true">{{ pad(groupIndex + 1) }}</span>
                                    {{ group.label }}
                                </h2>
                                <div class="fs-faq">
                                    <details v-for="faq in group.items" :key="faq.id" class="fs-faqitem">
                                        <summary>{{ faq.question }}</summary>
                                        <p class="fs-faq__answer fs-faqitem__answer">{{ faq.answer }}</p>
                                    </details>
                                </div>
                            </section>
                        </template>
                        <EmptyState v-else :text="$t('faq.empty')" variant="grid" tone="ink" />
                    </div>

                    <aside class="fs-faqpage__aside">
                        <AsideCta
                            class="fs-sticky"
                            :title="$t('faq.more_questions')"
                            :text="$t('faq.more_text')"
                            :actions="[{ label: $t('faq.write'), href: $url('contact') }]"
                        />
                    </aside>
                </div>
            </div>
        </section>
    </div>
</template>

<script lang="ts">
import { defineComponent, type PropType } from 'vue';
import AsideCta from '@/components/content/AsideCta.vue';
import EmptyState from '@/components/content/EmptyState.vue';
import { pad, slugify } from '@/components/content/content-utils';
import PageHead from '@/components/public/PageHead.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { FaqItem, PagePayload } from '@/types/content';

export interface FaqGroup {
    key: string;
    id: string;
    label: string;
    items: FaqItem[];
}

export default defineComponent({
    name: 'FaqPage',
    components: { AsideCta, EmptyState, PageHead },
    layout: PublicLayout,
    props: {
        page: { type: Object as PropType<PagePayload>, required: true },
        faqs: { type: Array as PropType<FaqItem[]>, default: () => [] },
    },
    computed: {
        /** Groups keep the editor's ordering: first appearance of a category decides its position. */
        groups(): FaqGroup[] {
            const groups = new Map<string, FaqGroup>();
            for (const faq of this.faqs) {
                const key = (faq.category ?? '').trim();
                let group = groups.get(key);
                if (!group) {
                    group = { key, id: `faq-${slugify(key) || 'general'}`, label: this.categoryLabel(key), items: [] };
                    groups.set(key, group);
                }
                group.items.push(faq);
            }
            return [...groups.values()];
        },
        showGroups(): boolean {
            return this.groups.length > 1 || (this.groups.length === 1 && this.groups[0]?.key !== '');
        },
    },
    methods: {
        pad,
        /** Known category keys are translated; free text categories from the CMS are shown as written. */
        categoryLabel(key: string): string {
            const lookup = `faq.categories.${slugify(key) || 'general'}`;
            const dict = (this.$page.props.t ?? {}) as Record<string, string>;
            if (lookup in dict) {
                return this.$t(lookup);
            }
            return key ? key.charAt(0).toUpperCase() + key.slice(1) : this.$t('faq.categories.general');
        },
    },
});
</script>
