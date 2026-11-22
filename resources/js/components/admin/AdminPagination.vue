<template>
    <nav v-if="links.length > 3" aria-label="Stranice" class="mt-3">
        <ul class="pagination pagination-sm flex-wrap mb-0">
            <li
                v-for="(link, index) in links"
                :key="index"
                class="page-item"
                :class="{ active: link.active, disabled: !link.url }"
            >
                <Link
                    v-if="link.url"
                    class="page-link"
                    :href="link.url"
                    preserve-scroll
                    :aria-current="link.active ? 'page' : undefined"
                >
                    {{ clean(link.label) }}
                </Link>
                <span v-else class="page-link">{{ clean(link.label) }}</span>
            </li>
        </ul>
    </nav>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';

export interface PaginatorLink {
    url: string | null;
    label: string;
    active: boolean;
}

/** Renders Laravel's LengthAwarePaginator links. */
export default defineComponent({
    name: 'AdminPagination',
    components: { Link },
    props: {
        links: { type: Array as PropType<PaginatorLink[]>, default: () => [] },
    },
    methods: {
        clean(label: string): string {
            // Laravel falls back to the raw key when lang/*/pagination.php is absent.
            if (label.includes('pagination.previous')) {
                return '‹ Prethodna';
            }
            if (label.includes('pagination.next')) {
                return 'Sledeća ›';
            }
            return label
                .replace('&laquo;', '‹')
                .replace('&raquo;', '›')
                .replace(/&[a-z]+;/g, '')
                .trim();
        },
    },
});
</script>
