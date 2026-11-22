<template>
    <fieldset class="adm-list-editor">
        <legend class="form-label fw-semibold">{{ label }}</legend>
        <p v-if="hint" class="form-text mt-0 mb-2">{{ hint }}</p>
        <div class="adm-lang-pair">
            <div v-for="locale in locales" :key="locale">
                <p class="small fw-semibold mb-2">
                    <span class="adm-lang-tag">{{ locale.toUpperCase() }}</span>
                    {{ locale === 'sr' ? 'srpski (izvor)' : 'engleski' }}
                </p>
                <ol class="list-unstyled d-grid gap-2 mb-2">
                    <li
                        v-for="(item, index) in itemsFor(locale)"
                        :key="`${locale}-${index}`"
                        class="border rounded p-2"
                    >
                        <template v-if="kind === 'pairs'">
                            <label class="form-label small" :for="`${id}-${locale}-${index}-title`"
                                >Naslov {{ index + 1 }}</label
                            >
                            <input
                                :id="`${id}-${locale}-${index}-title`"
                                type="text"
                                class="form-control form-control-sm"
                                :class="{ 'is-invalid': errorFor(locale, index, 'title') }"
                                maxlength="120"
                                :lang="langAttr(locale)"
                                :value="pairAt(locale, index).title"
                                @input="updatePair(locale, index, 'title', ($event.target as HTMLInputElement).value)"
                            />
                            <div v-if="errorFor(locale, index, 'title')" class="invalid-feedback">
                                {{ errorFor(locale, index, 'title') }}
                            </div>
                            <label class="form-label small mt-2" :for="`${id}-${locale}-${index}-text`"
                                >Tekst {{ index + 1 }}</label
                            >
                            <textarea
                                :id="`${id}-${locale}-${index}-text`"
                                class="form-control form-control-sm"
                                :class="{ 'is-invalid': errorFor(locale, index, 'text') }"
                                rows="2"
                                maxlength="500"
                                :lang="langAttr(locale)"
                                :value="pairAt(locale, index).text"
                                @input="updatePair(locale, index, 'text', ($event.target as HTMLTextAreaElement).value)"
                            ></textarea>
                            <div v-if="errorFor(locale, index, 'text')" class="invalid-feedback">
                                {{ errorFor(locale, index, 'text') }}
                            </div>
                        </template>
                        <template v-else>
                            <label class="visually-hidden" :for="`${id}-${locale}-${index}`"
                                >{{ label }} {{ index + 1 }} ({{ locale.toUpperCase() }})</label
                            >
                            <input
                                :id="`${id}-${locale}-${index}`"
                                type="text"
                                class="form-control form-control-sm"
                                :class="{ 'is-invalid': errorFor(locale, index) }"
                                maxlength="120"
                                :lang="langAttr(locale)"
                                :value="stringAt(locale, index)"
                                @input="updateString(locale, index, ($event.target as HTMLInputElement).value)"
                            />
                            <div v-if="errorFor(locale, index)" class="invalid-feedback">
                                {{ errorFor(locale, index) }}
                            </div>
                        </template>
                        <div class="d-flex gap-1 mt-2">
                            <button
                                type="button"
                                class="adm-btn adm-btn--ghost adm-btn--sm"
                                :disabled="index === 0"
                                :aria-label="`Pomeri stavku ${index + 1} gore`"
                                @click="move(locale, index, -1)"
                            >
                                Gore
                            </button>
                            <button
                                type="button"
                                class="adm-btn adm-btn--ghost adm-btn--sm"
                                :disabled="index === itemsFor(locale).length - 1"
                                :aria-label="`Pomeri stavku ${index + 1} dole`"
                                @click="move(locale, index, 1)"
                            >
                                Dole
                            </button>
                            <button
                                type="button"
                                class="adm-btn adm-btn--ghost adm-btn--sm ms-auto"
                                :aria-label="`Ukloni stavku ${index + 1}`"
                                @click="remove(locale, index)"
                            >
                                Ukloni
                            </button>
                        </div>
                    </li>
                </ol>
                <p v-if="!itemsFor(locale).length" class="small text-muted">Nema stavki.</p>
                <button
                    type="button"
                    class="adm-btn adm-btn--ghost adm-btn--sm"
                    :disabled="itemsFor(locale).length >= max"
                    @click="add(locale)"
                >
                    Dodaj stavku ({{ locale.toUpperCase() }})
                </button>
                <div v-if="errors[`${name}.${locale}`]" class="text-danger small mt-1">
                    {{ errors[`${name}.${locale}`] }}
                </div>
            </div>
        </div>
    </fieldset>
</template>

<script lang="ts">
import { defineComponent, type PropType } from 'vue';

export interface HighlightItem {
    title: string;
    text: string;
}

export type ListItem = HighlightItem | string;
export type LocalizedList = Record<'sr' | 'en', ListItem[]>;

/**
 * Repeatable list per locale: either {title, text} pairs (highlights) or
 * plain strings (amenities). Errors are read from keys like "highlights.sr.0.title".
 */
export default defineComponent({
    name: 'LocalizedListEditor',
    props: {
        id: { type: String, required: true },
        name: { type: String, required: true },
        label: { type: String, required: true },
        kind: { type: String as PropType<'pairs' | 'strings'>, default: 'strings' },
        modelValue: { type: Object as PropType<LocalizedList>, required: true },
        errors: { type: Object as PropType<Record<string, string>>, default: () => ({}) },
        max: { type: Number, default: 10 },
        hint: { type: String, default: '' },
    },
    emits: ['update:modelValue'],
    data() {
        return { locales: ['sr', 'en'] as const };
    },
    methods: {
        itemsFor(locale: 'sr' | 'en'): ListItem[] {
            return this.modelValue[locale] ?? [];
        },
        pairAt(locale: 'sr' | 'en', index: number): HighlightItem {
            const item = this.itemsFor(locale)[index];
            return typeof item === 'object' && item !== null ? item : { title: '', text: '' };
        },
        stringAt(locale: 'sr' | 'en', index: number): string {
            const item = this.itemsFor(locale)[index];
            return typeof item === 'string' ? item : '';
        },
        langAttr(locale: 'sr' | 'en'): string {
            return locale === 'sr' ? 'sr-Latn' : 'en';
        },
        emitList(locale: 'sr' | 'en', items: ListItem[]): void {
            this.$emit('update:modelValue', { ...this.modelValue, [locale]: items });
        },
        updatePair(locale: 'sr' | 'en', index: number, field: keyof HighlightItem, value: string): void {
            const items = [...this.itemsFor(locale)];
            items[index] = { ...this.pairAt(locale, index), [field]: value };
            this.emitList(locale, items);
        },
        updateString(locale: 'sr' | 'en', index: number, value: string): void {
            const items = [...this.itemsFor(locale)];
            items[index] = value;
            this.emitList(locale, items);
        },
        add(locale: 'sr' | 'en'): void {
            const blank: ListItem = this.kind === 'pairs' ? { title: '', text: '' } : '';
            this.emitList(locale, [...this.itemsFor(locale), blank]);
        },
        remove(locale: 'sr' | 'en', index: number): void {
            this.emitList(
                locale,
                this.itemsFor(locale).filter((_, i) => i !== index),
            );
        },
        move(locale: 'sr' | 'en', index: number, delta: number): void {
            const items = [...this.itemsFor(locale)];
            const target = index + delta;
            if (target < 0 || target >= items.length) return;
            const [moved] = items.splice(index, 1);
            if (moved === undefined) return;
            items.splice(target, 0, moved);
            this.emitList(locale, items);
        },
        errorFor(locale: 'sr' | 'en', index: number, field?: string): string | undefined {
            const key = field ? `${this.name}.${locale}.${index}.${field}` : `${this.name}.${locale}.${index}`;
            return this.errors[key];
        },
    },
});
</script>
