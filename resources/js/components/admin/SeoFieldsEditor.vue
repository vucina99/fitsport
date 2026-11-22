<template>
    <div class="d-grid gap-3">
        <div class="adm-lang-pair">
            <div v-for="locale in locales" :key="`t-${locale}`">
                <label class="form-label" :for="`${id}-title-${locale}`">
                    SEO naslov <span class="adm-lang-tag">{{ locale.toUpperCase() }}</span>
                </label>
                <input
                    :id="`${id}-title-${locale}`"
                    type="text"
                    class="form-control"
                    :class="{ 'is-invalid': errors[`seo_title.${locale}`] }"
                    :maxlength="titleMax"
                    :lang="locale === 'sr' ? 'sr-Latn' : 'en'"
                    :value="title[locale] ?? ''"
                    :aria-describedby="`${id}-title-${locale}-count`"
                    @input="$emit('update:title', { ...title, [locale]: ($event.target as HTMLInputElement).value })"
                />
                <div v-if="errors[`seo_title.${locale}`]" class="invalid-feedback">
                    {{ errors[`seo_title.${locale}`] }}
                </div>
                <div
                    :id="`${id}-title-${locale}-count`"
                    class="form-text"
                    :class="counterClass(title[locale], titleIdeal)"
                    aria-live="polite"
                >
                    {{ length(title[locale]) }} / {{ titleIdeal }} preporučeno (najviše {{ titleMax }})
                </div>
            </div>
        </div>
        <div class="adm-lang-pair">
            <div v-for="locale in locales" :key="`d-${locale}`">
                <label class="form-label" :for="`${id}-desc-${locale}`">
                    SEO opis <span class="adm-lang-tag">{{ locale.toUpperCase() }}</span>
                </label>
                <textarea
                    :id="`${id}-desc-${locale}`"
                    class="form-control"
                    rows="3"
                    :class="{ 'is-invalid': errors[`seo_description.${locale}`] }"
                    :maxlength="descriptionMax"
                    :lang="locale === 'sr' ? 'sr-Latn' : 'en'"
                    :value="description[locale] ?? ''"
                    :aria-describedby="`${id}-desc-${locale}-count`"
                    @input="
                        $emit('update:description', {
                            ...description,
                            [locale]: ($event.target as HTMLTextAreaElement).value,
                        })
                    "
                ></textarea>
                <div v-if="errors[`seo_description.${locale}`]" class="invalid-feedback">
                    {{ errors[`seo_description.${locale}`] }}
                </div>
                <div
                    :id="`${id}-desc-${locale}-count`"
                    class="form-text"
                    :class="counterClass(description[locale], descriptionIdeal)"
                    aria-live="polite"
                >
                    {{ length(description[locale]) }} / {{ descriptionIdeal }} preporučeno (najviše
                    {{ descriptionMax }})
                </div>
            </div>
        </div>
        <p class="form-text mb-0">
            Ako polje ostane prazno, koristi se naslov i uvod stranice. Pretraživači sami odlučuju šta prikazuju.
        </p>
    </div>
</template>

<script lang="ts">
import { defineComponent, type PropType } from 'vue';
import type { Translations } from './TranslatableField.vue';

/**
 * SEO title and description for SR and EN with live character counters.
 */
export default defineComponent({
    name: 'SeoFieldsEditor',
    props: {
        id: { type: String, default: 'seo' },
        title: { type: Object as PropType<Translations>, required: true },
        description: { type: Object as PropType<Translations>, required: true },
        errors: { type: Object as PropType<Record<string, string>>, default: () => ({}) },
        titleIdeal: { type: Number, default: 60 },
        titleMax: { type: Number, default: 70 },
        descriptionIdeal: { type: Number, default: 155 },
        descriptionMax: { type: Number, default: 170 },
    },
    emits: ['update:title', 'update:description'],
    data() {
        return { locales: ['sr', 'en'] as const };
    },
    methods: {
        length(value: string | null | undefined): number {
            return (value ?? '').length;
        },
        counterClass(value: string | null | undefined, ideal: number): string {
            return this.length(value) > ideal ? 'text-warning-emphasis' : '';
        },
    },
});
</script>
