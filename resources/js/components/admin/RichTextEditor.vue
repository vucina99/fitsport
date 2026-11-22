<template>
    <div class="adm-editor" :class="{ 'border-danger': invalid }">
        <div class="adm-editor__bar" role="toolbar" aria-label="Formatiranje teksta">
            <button
                v-for="action in actions"
                :key="action.key"
                type="button"
                :class="{ 'is-active': isActive(action) }"
                :aria-pressed="isActive(action) ? 'true' : 'false'"
                :title="action.title"
                :aria-label="action.title"
                @click="run(action)"
            >
                {{ action.label }}
            </button>
        </div>
        <div :id="id" ref="content" class="adm-editor__content"></div>
        <textarea
            v-if="!ready"
            class="form-control border-0"
            rows="8"
            :value="modelValue"
            readonly
            aria-hidden="true"
        ></textarea>
    </div>
</template>

<script lang="ts">
import { defineComponent, markRaw } from 'vue';
import type { Editor } from '@tiptap/core';

interface Action {
    key: string;
    label: string;
    title: string;
    level?: 2 | 3;
}

/**
 * TipTap editor wrapped in an Options API component. The editor instance is
 * created in mounted() (browser only) and kept out of Vue reactivity.
 * Output HTML is sanitized again on the server before it is stored.
 */
export default defineComponent({
    name: 'RichTextEditor',
    props: {
        id: { type: String, required: true },
        modelValue: { type: String, default: '' },
        invalid: { type: Boolean, default: false },
    },
    emits: ['update:modelValue'],
    data() {
        return {
            editor: null as Editor | null,
            ready: false,
            tick: 0,
            actions: [
                { key: 'bold', label: 'B', title: 'Podebljano' },
                { key: 'italic', label: 'I', title: 'Kurziv' },
                { key: 'heading', label: 'H2', title: 'Podnaslov', level: 2 },
                { key: 'heading', label: 'H3', title: 'Manji podnaslov', level: 3 },
                { key: 'bulletList', label: '•', title: 'Lista' },
                { key: 'orderedList', label: '1.', title: 'Numerisana lista' },
                { key: 'blockquote', label: '"', title: 'Citat' },
                { key: 'link', label: 'Link', title: 'Dodaj ili ukloni link' },
                { key: 'undo', label: '↶', title: 'Poništi' },
                { key: 'redo', label: '↷', title: 'Vrati' },
            ] as Action[],
        };
    },
    watch: {
        modelValue(value: string) {
            if (this.editor && value !== this.editor.getHTML()) {
                this.editor.commands.setContent(value || '', { emitUpdate: false });
            }
        },
    },
    async mounted() {
        const [{ Editor }, { default: StarterKit }, { default: Link }] = await Promise.all([
            import('@tiptap/core'),
            import('@tiptap/starter-kit'),
            import('@tiptap/extension-link'),
        ]);
        this.editor = markRaw(
            new Editor({
                element: this.$refs.content as HTMLElement,
                extensions: [
                    StarterKit.configure({ heading: { levels: [2, 3] }, link: false }),
                    Link.configure({ openOnClick: false, protocols: ['http', 'https', 'mailto', 'tel'] }),
                ],
                content: this.modelValue || '',
                editorProps: { attributes: { 'aria-label': 'Sadržaj', role: 'textbox', 'aria-multiline': 'true' } },
                onUpdate: ({ editor }) => {
                    this.$emit('update:modelValue', editor.isEmpty ? '' : editor.getHTML());
                },
                onTransaction: () => {
                    this.tick++;
                },
            }),
        );
        this.ready = true;
    },
    beforeUnmount() {
        this.editor?.destroy();
    },
    methods: {
        isActive(action: Action): boolean {
            void this.tick;
            if (!this.editor) return false;
            return action.level
                ? this.editor.isActive('heading', { level: action.level })
                : this.editor.isActive(action.key);
        },
        run(action: Action): void {
            const chain = this.editor?.chain().focus();
            if (!chain) return;
            switch (action.key) {
                case 'bold':
                    chain.toggleBold().run();
                    break;
                case 'italic':
                    chain.toggleItalic().run();
                    break;
                case 'heading':
                    chain.toggleHeading({ level: action.level ?? 2 }).run();
                    break;
                case 'bulletList':
                    chain.toggleBulletList().run();
                    break;
                case 'orderedList':
                    chain.toggleOrderedList().run();
                    break;
                case 'blockquote':
                    chain.toggleBlockquote().run();
                    break;
                case 'undo':
                    chain.undo().run();
                    break;
                case 'redo':
                    chain.redo().run();
                    break;
                case 'link': {
                    if (this.editor?.isActive('link')) {
                        chain.unsetLink().run();
                        break;
                    }
                    const url = window.prompt('Adresa linka (https://...)');
                    if (url && /^(https?:\/\/|mailto:|tel:|\/)/.test(url)) {
                        chain.extendMarkRange('link').setLink({ href: url }).run();
                    }
                    break;
                }
            }
        },
    },
});
</script>
