<template>
    <div
        ref="dialog"
        class="fs-viewer"
        role="dialog"
        aria-modal="true"
        :aria-label="$t('gallery.dialog')"
        :aria-describedby="item.caption ? 'fs-viewer-caption' : undefined"
        @keydown="onKeydown"
        @click.self="close"
    >
        <div class="fs-viewer__bar">
            <p class="fs-viewer__count" aria-live="polite">
                <span aria-hidden="true">
                    <strong>{{ pad(index + 1) }}</strong> / {{ pad(items.length) }}
                </span>
                <span class="visually-hidden">{{
                    $t('gallery.position', { current: index + 1, total: items.length })
                }}</span>
            </p>
            <button
                ref="closeButton"
                type="button"
                class="fs-viewer__btn"
                :aria-label="$t('gallery.close')"
                @click="close"
            >
                <svg viewBox="0 0 16 16" aria-hidden="true" focusable="false">
                    <path
                        d="M2 2l12 12M14 2 2 14"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="square"
                        fill="none"
                    />
                </svg>
            </button>
        </div>

        <figure class="fs-viewer__figure" @click.self="close">
            <img
                :key="item.id"
                class="fs-viewer__img"
                :src="item.large || item.src"
                :srcset="item.srcset || undefined"
                :sizes="item.srcset ? '(min-width: 1240px) 1200px, 100vw' : undefined"
                :alt="item.alt"
                :width="item.width || undefined"
                :height="item.height || undefined"
                decoding="async"
            />
            <figcaption
                v-if="item.caption || item.credit || item.demo"
                id="fs-viewer-caption"
                class="fs-viewer__caption"
            >
                <span v-if="item.demo" class="fs-demo-badge">{{ $t('demo') }}</span>
                <span v-if="item.caption">{{ item.caption }}</span>
                <small v-if="item.credit">{{ $t('gallery.credit', { name: item.credit }) }}</small>
            </figcaption>
        </figure>

        <div v-if="items.length > 1" class="fs-viewer__nav">
            <button type="button" class="fs-viewer__btn" :aria-label="$t('gallery.prev')" @click="step(-1)">
                <ArrowIcon direction="left" class-name="fs-viewer__arrow" />
            </button>
            <button type="button" class="fs-viewer__btn" :aria-label="$t('gallery.next')" @click="step(1)">
                <ArrowIcon class-name="fs-viewer__arrow" />
            </button>
        </div>
    </div>
</template>

<script lang="ts">
import { defineComponent, type PropType } from 'vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import type { MediaItem } from '@/types/content';
import { pad } from './content-utils';

const FOCUSABLE = 'button:not([disabled]), a[href], [tabindex]:not([tabindex="-1"])';

/**
 * Modal photo viewer. It is mounted only after a visitor opens a photo, so all
 * DOM access lives in lifecycle hooks and handlers and never runs during SSR.
 * The parent owns the trigger element and restores focus to it on close.
 */
export default defineComponent({
    name: 'GalleryLightbox',
    components: { ArrowIcon },
    props: {
        items: { type: Array as PropType<MediaItem[]>, required: true },
        index: { type: Number, required: true },
    },
    emits: {
        close: () => true,
        change: (index: number) => Number.isInteger(index),
    },
    computed: {
        item(): MediaItem {
            return this.items[this.index] ?? (this.items[0] as MediaItem);
        },
    },
    mounted() {
        document.documentElement.classList.add('is-scroll-locked');
        (this.$refs.closeButton as HTMLButtonElement | undefined)?.focus();
    },
    beforeUnmount() {
        document.documentElement.classList.remove('is-scroll-locked');
    },
    methods: {
        pad,
        close(): void {
            this.$emit('close');
        },
        step(direction: number): void {
            const total = this.items.length;
            if (total < 2) {
                return;
            }
            this.$emit('change', (this.index + direction + total) % total);
        },
        onKeydown(event: KeyboardEvent): void {
            switch (event.key) {
                case 'Escape':
                    event.preventDefault();
                    this.close();
                    break;
                case 'ArrowLeft':
                    event.preventDefault();
                    this.step(-1);
                    break;
                case 'ArrowRight':
                    event.preventDefault();
                    this.step(1);
                    break;
                case 'Tab':
                    this.trapFocus(event);
                    break;
            }
        },
        trapFocus(event: KeyboardEvent): void {
            const dialog = this.$refs.dialog as HTMLElement | undefined;
            if (!dialog) {
                return;
            }
            const focusable = Array.from(dialog.querySelectorAll<HTMLElement>(FOCUSABLE));
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (!first || !last) {
                event.preventDefault();
                return;
            }
            const active = document.activeElement;
            if (event.shiftKey && (active === first || !dialog.contains(active))) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && (active === last || !dialog.contains(active))) {
                event.preventDefault();
                first.focus();
            }
        },
    },
});
</script>
