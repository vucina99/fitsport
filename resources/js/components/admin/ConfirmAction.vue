<template>
    <span>
        <button type="button" :class="buttonClass" @click="open">{{ label }}</button>
        <Teleport to="body">
            <div ref="modal" class="modal fade" tabindex="-1" :aria-labelledby="`${uid}-title`" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h2 :id="`${uid}-title`" class="modal-title h5">{{ title }}</h2>
                            <button
                                type="button"
                                class="btn-close"
                                data-bs-dismiss="modal"
                                aria-label="Zatvori"
                            ></button>
                        </div>
                        <div class="modal-body">{{ message }}</div>
                        <div class="modal-footer">
                            <button type="button" class="adm-btn adm-btn--ghost" data-bs-dismiss="modal">
                                Odustani
                            </button>
                            <button
                                type="button"
                                class="adm-btn"
                                :class="danger ? 'adm-btn--danger' : 'adm-btn--primary'"
                                :disabled="processing"
                                @click="confirm"
                            >
                                {{ confirmLabel }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </Teleport>
    </span>
</template>

<script lang="ts">
import { router } from '@inertiajs/vue3';
import { defineComponent, markRaw, type PropType } from 'vue';
import type { Modal } from 'bootstrap';

/**
 * Confirmation dialog built on Bootstrap's Modal JavaScript (focus handling,
 * Escape, backdrop). Bootstrap JS is loaded lazily and only in the CMS.
 */
export default defineComponent({
    name: 'ConfirmAction',
    props: {
        label: { type: String, required: true },
        title: { type: String, default: 'Potvrda' },
        message: { type: String, required: true },
        confirmLabel: { type: String, default: 'Potvrdi' },
        url: { type: String, required: true },
        method: { type: String as PropType<'delete' | 'post' | 'patch' | 'put'>, default: 'delete' },
        data: { type: Object as PropType<Record<string, string | number | boolean | null>>, default: () => ({}) },
        danger: { type: Boolean, default: true },
        buttonClass: { type: String, default: 'adm-btn adm-btn--danger adm-btn--sm' },
    },
    data() {
        return {
            modal: null as Modal | null,
            processing: false,
            uid: `confirm-${Math.random().toString(36).slice(2, 8)}`,
        };
    },
    beforeUnmount() {
        this.modal?.dispose();
    },
    methods: {
        async open(): Promise<void> {
            if (!this.modal) {
                const { default: Modal } = await import('bootstrap/js/dist/modal');
                this.modal = markRaw(new Modal(this.$refs.modal as HTMLElement));
            }
            this.modal.show();
        },
        confirm(): void {
            router.visit(this.url, {
                method: this.method,
                data: this.data,
                preserveScroll: true,
                onStart: () => (this.processing = true),
                onFinish: () => {
                    this.processing = false;
                    this.modal?.hide();
                },
            });
        },
    },
});
</script>
