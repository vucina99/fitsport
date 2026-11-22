<template>
    <span class="adm-pill" :class="tone">{{ text }}</span>
</template>

<script lang="ts">
import { defineComponent, type PropType } from 'vue';

const CONTENT: Record<string, [string, string]> = {
    draft: ['Nacrt', 'adm-pill--warn'],
    published: ['Objavljeno', 'adm-pill--ok'],
    scheduled: ['Zakazano', ''],
    new: ['Novo', 'adm-pill--alert'],
    read: ['Pročitano', ''],
    archived: ['Arhivirano', ''],
    in_review: ['U obradi', 'adm-pill--warn'],
    resolved: ['Rešeno', 'adm-pill--ok'],
    closed: ['Zatvoreno', ''],
    cancelled: ['Otkazano', 'adm-pill--alert'],
};

const TRANSLATION: Record<string, [string, string]> = {
    approved: ['EN odobren', 'adm-pill--ok'],
    needs_translation: ['Potreban prevod', 'adm-pill--alert'],
    machine_draft: ['Mašinski nacrt', 'adm-pill--warn'],
    needs_review: ['EN čeka proveru', 'adm-pill--warn'],
};

export default defineComponent({
    name: 'StatusPill',
    props: {
        status: { type: String, required: true },
        kind: { type: String as PropType<'content' | 'translation'>, default: 'content' },
    },
    computed: {
        entry(): [string, string] {
            const map = this.kind === 'translation' ? TRANSLATION : CONTENT;
            return map[this.status] ?? [this.status, ''];
        },
        text(): string {
            return this.entry[0];
        },
        tone(): string {
            return this.entry[1];
        },
    },
});
</script>
