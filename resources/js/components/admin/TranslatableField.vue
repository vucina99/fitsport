<template>
    <div class="adm-lang-pair">
        <div v-for="locale in locales" :key="locale">
            <label class="form-label" :for="`${id}-${locale}`">
                {{ label }}
                <span class="adm-lang-tag">{{ locale.toUpperCase() }}</span>
                <span v-if="required && locale === 'sr'" class="text-danger" aria-hidden="true">*</span>
            </label>
            <RichTextEditor
                v-if="type === 'rich'"
                :id="`${id}-${locale}`"
                :model-value="modelValue[locale] ?? ''"
                :invalid="Boolean(errorFor(locale))"
                @update:model-value="update(locale, $event)"
            />
            <textarea
                v-else-if="type === 'textarea'"
                :id="`${id}-${locale}`"
                class="form-control"
                :class="{ 'is-invalid': errorFor(locale) }"
                :rows="rows"
                :maxlength="maxlength || undefined"
                :value="modelValue[locale] ?? ''"
                :lang="locale === 'sr' ? 'sr-Latn' : 'en'"
                @input="update(locale, ($event.target as HTMLTextAreaElement).value)"
            ></textarea>
            <input
                v-else
                :id="`${id}-${locale}`"
                type="text"
                class="form-control"
                :class="{ 'is-invalid': errorFor(locale) }"
                :maxlength="maxlength || undefined"
                :value="modelValue[locale] ?? ''"
                :lang="locale === 'sr' ? 'sr-Latn' : 'en'"
                @input="update(locale, ($event.target as HTMLInputElement).value)"
            />
            <div v-if="errorFor(locale)" class="invalid-feedback">{{ errorFor(locale) }}</div>
            <div v-if="hint && locale === 'sr'" class="form-text">{{ hint }}</div>
        </div>
    </div>
</template>

<script lang="ts">
import { defineComponent, type PropType } from 'vue';
import RichTextEditor from './RichTextEditor.vue';

export type Translations = Partial<Record<'sr' | 'en', string | null>>;

/**
 * Serbian (source) and English fields side by side. Errors are read from
 * Laravel keys such as "title.sr" / "title.en".
 */
export default defineComponent({
    name: 'TranslatableField',
    components: { RichTextEditor },
    props: {
        id: { type: String, required: true },
        name: { type: String, required: true },
        label: { type: String, required: true },
        modelValue: { type: Object as PropType<Translations>, required: true },
        errors: { type: Object as PropType<Record<string, string>>, default: () => ({}) },
        type: { type: String as PropType<'text' | 'textarea' | 'rich'>, default: 'text' },
        rows: { type: Number, default: 3 },
        maxlength: { type: Number, default: 0 },
        required: { type: Boolean, default: false },
        hint: { type: String, default: '' },
    },
    emits: ['update:modelValue'],
    data() {
        return { locales: ['sr', 'en'] as const };
    },
    methods: {
        update(locale: 'sr' | 'en', value: string): void {
            this.$emit('update:modelValue', { ...this.modelValue, [locale]: value });
        },
        errorFor(locale: string): string | undefined {
            return this.errors[`${this.name}.${locale}`] ?? (locale === 'sr' ? this.errors[this.name] : undefined);
        },
    },
});
</script>
