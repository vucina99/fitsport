<template>
    <svg
        :class="className"
        :viewBox="`0 0 ${size} ${size}`"
        aria-hidden="true"
        focusable="false"
        shape-rendering="crispEdges"
    >
        <path :d="path" fill="currentColor" />
    </svg>
</template>

<script lang="ts">
import { defineComponent } from 'vue';

const SIZE = 25;

/** The three 7x7 corner squares every QR code has. */
function isFinder(x: number, y: number): boolean {
    const corners: [number, number][] = [
        [0, 0],
        [SIZE - 7, 0],
        [0, SIZE - 7],
    ];
    return corners.some(([cx, cy]) => x >= cx - 1 && x <= cx + 7 && y >= cy - 1 && y <= cy + 7);
}

function finderModule(x: number, y: number): boolean {
    const lx = x >= SIZE - 7 ? x - (SIZE - 7) : x;
    const ly = y >= SIZE - 7 ? y - (SIZE - 7) : y;
    if (lx > 6 || ly > 6) {
        return false;
    }
    const ring = lx === 0 || lx === 6 || ly === 0 || ly === 6;
    const core = lx >= 2 && lx <= 4 && ly >= 2 && ly <= 4;
    return ring || core;
}

/**
 * A decorative QR-like pattern for illustrations (the GoFitness phone on the One
 * Pass page). It encodes nothing. The modules come from a fixed seed, so the
 * server and the browser draw the same picture.
 */
export default defineComponent({
    name: 'QrArt',
    props: {
        className: { type: String, default: '' },
    },
    data() {
        return { size: SIZE };
    },
    computed: {
        path(): string {
            let seed = 20261210;
            const random = (): number => {
                seed = (seed * 1103515245 + 12345) % 2147483648;
                return seed / 2147483648;
            };
            const parts: string[] = [];
            for (let y = 0; y < SIZE; y++) {
                for (let x = 0; x < SIZE; x++) {
                    const on = isFinder(x, y) ? finderModule(x, y) : random() > 0.52;
                    if (on) {
                        parts.push(`M${x} ${y}h1v1h-1z`);
                    }
                }
            }
            return parts.join('');
        },
    },
});
</script>
