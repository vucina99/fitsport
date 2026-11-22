<template>
    <figure class="fs-art" :class="{ 'fs-art--cut': cut }" :style="ratioStyle">
        <img
            v-if="image"
            :src="image.src"
            :srcset="image.srcset || undefined"
            :sizes="image.srcset ? sizes : undefined"
            :alt="image.alt"
            :width="image.width || undefined"
            :height="image.height || undefined"
            :loading="eager ? 'eager' : 'lazy'"
            :fetchpriority="eager ? 'high' : undefined"
            decoding="async"
        />
        <svg
            v-else
            class="fs-art__svg"
            :viewBox="`0 0 400 500`"
            preserveAspectRatio="xMidYMid slice"
            aria-hidden="true"
            focusable="false"
        >
            <defs>
                <linearGradient :id="`g-${uid}`" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" :stop-color="palette.from" />
                    <stop offset="1" :stop-color="palette.to" />
                </linearGradient>
                <pattern :id="`p-${uid}`" width="20" height="20" patternUnits="userSpaceOnUse">
                    <path d="M20 0H0V20" fill="none" stroke="rgba(255,255,255,0.06)" stroke-width="1" />
                </pattern>
            </defs>
            <rect width="400" height="500" :fill="`url(#g-${uid})`" />
            <rect width="400" height="500" :fill="`url(#p-${uid})`" />

            <!-- Track: slanted parallel bars taken from the FS mark -->
            <g v-if="variant === 'track'" transform="skewX(-30)">
                <rect x="250" y="-20" width="58" height="560" fill="#F47920" />
                <rect x="330" y="-20" width="58" height="560" fill="#F47920" opacity="0.45" />
                <rect x="410" y="-20" width="58" height="560" fill="#F47920" opacity="0.18" />
                <rect x="40" y="380" width="160" height="6" fill="#ffffff" opacity="0.5" />
                <rect x="40" y="396" width="96" height="6" fill="#ffffff" opacity="0.3" />
            </g>

            <!-- Lanes: running track arcs, one lane in orange -->
            <g v-else-if="variant === 'lanes'" fill="none" stroke-width="2">
                <circle v-for="n in 7" :key="n" cx="420" cy="520" :r="90 + n * 46" stroke="rgba(255,255,255,0.16)" />
                <circle cx="420" cy="520" r="320" stroke="#F47920" stroke-width="10" />
                <path d="M30 90h120" stroke="#F47920" stroke-width="6" />
            </g>

            <!-- Grid: weekly rhythm, a calendar of dots with highlighted sessions -->
            <g v-else-if="variant === 'grid'">
                <template v-for="row in 9" :key="`r${row}`">
                    <circle
                        v-for="col in 7"
                        :key="`c${row}-${col}`"
                        :cx="38 + col * 44"
                        :cy="40 + row * 46"
                        r="3.5"
                        fill="rgba(255,255,255,0.28)"
                    />
                </template>
                <rect x="72" y="118" width="14" height="96" rx="2" fill="#F47920" />
                <rect x="204" y="210" width="14" height="140" rx="2" fill="#F47920" />
                <rect x="292" y="72" width="14" height="70" rx="2" fill="#F47920" opacity="0.6" />
                <rect x="160" y="350" width="14" height="60" rx="2" fill="#ffffff" opacity="0.6" />
            </g>

            <!-- Pulse: heart-rate line crossing the frame -->
            <g v-else-if="variant === 'pulse'" fill="none">
                <path
                    d="M-10 300h120l24-70 30 150 28-200 26 120h220"
                    stroke="#F47920"
                    stroke-width="7"
                    stroke-linejoin="round"
                />
                <path d="M-10 330h400" stroke="rgba(255,255,255,0.14)" stroke-width="2" />
                <path d="M-10 270h400" stroke="rgba(255,255,255,0.08)" stroke-width="2" />
            </g>

            <!-- Monogram: oversized FS mark bleeding off the frame -->
            <g v-else>
                <g transform="translate(-70 70) skewX(-28)">
                    <rect x="130" y="40" width="300" height="70" rx="6" fill="rgba(255,255,255,0.1)" />
                    <rect x="130" y="150" width="230" height="70" rx="6" fill="rgba(255,255,255,0.1)" />
                    <rect x="130" y="40" width="70" height="380" rx="6" fill="rgba(255,255,255,0.1)" />
                    <rect x="250" y="260" width="300" height="70" rx="6" fill="#F47920" />
                    <rect x="480" y="150" width="70" height="180" rx="6" fill="#F47920" />
                </g>
            </g>
        </svg>
        <figcaption v-if="caption" class="fs-art__caption">{{ caption }}</figcaption>
    </figure>
</template>

<script lang="ts">
import { defineComponent, type PropType } from 'vue';

export interface ArtImage {
    src: string;
    srcset?: string | null;
    alt: string;
    width?: number | null;
    height?: number | null;
}

type Variant = 'monogram' | 'track' | 'lanes' | 'grid' | 'pulse';
type Tone = 'dark' | 'teal' | 'ink' | 'orange';

const PALETTES: Record<Tone, { from: string; to: string }> = {
    dark: { from: '#123F4E', to: '#001522' },
    teal: { from: '#1B5566', to: '#0D2531' },
    ink: { from: '#183642', to: '#000D14' },
    orange: { from: '#F7941D', to: '#F15A29' },
};

/**
 * Image frame. Shows a real photo when one is approved in the CMS, otherwise
 * a brand-built graphic. The graphics never pretend to be photos of a real venue.
 */
export default defineComponent({
    name: 'ArtFrame',
    props: {
        image: { type: Object as PropType<ArtImage | null>, default: null },
        variant: { type: String as PropType<Variant>, default: 'monogram' },
        tone: { type: String as PropType<Tone>, default: 'dark' },
        ratio: { type: String, default: '' },
        caption: { type: String, default: '' },
        cut: { type: Boolean, default: false },
        eager: { type: Boolean, default: false },
        sizes: { type: String, default: '(min-width: 992px) 50vw, 100vw' },
    },
    computed: {
        // Deterministic so server and client render identical ids; equal ids share equal defs.
        uid(): string {
            return `art-${this.tone}`;
        },
        palette(): { from: string; to: string } {
            return PALETTES[this.tone];
        },
        ratioStyle(): Record<string, string> | undefined {
            return this.ratio ? { '--art-ratio': this.ratio } : undefined;
        },
    },
});
</script>
