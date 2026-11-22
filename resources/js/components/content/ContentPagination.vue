<template>
    <nav v-if="pagination.last > 1" class="fs-pager" :aria-label="label || $t('pagination.label')">
        <Link v-if="pagination.prev" :href="pagination.prev" rel="prev" class="fs-pager__step">
            <ArrowIcon direction="left" class-name="fs-pager__arrow" />
            <span>{{ $t('pagination.prev') }}</span>
        </Link>
        <span v-else class="fs-pager__step is-disabled" aria-hidden="true">
            <ArrowIcon direction="left" class-name="fs-pager__arrow" />
            <span>{{ $t('pagination.prev') }}</span>
        </span>

        <span class="fs-pager__status" aria-current="page">
            <span aria-hidden="true">
                <strong>{{ pagination.current }}</strong>
                <span class="fs-pager__of">/ {{ pagination.last }}</span>
            </span>
            <span class="visually-hidden">{{
                $t('pagination.status', { current: pagination.current, last: pagination.last })
            }}</span>
        </span>

        <Link v-if="pagination.next" :href="pagination.next" rel="next" class="fs-pager__step fs-pager__step--next">
            <span>{{ $t('pagination.next') }}</span>
            <ArrowIcon class-name="fs-pager__arrow" />
        </Link>
        <span v-else class="fs-pager__step fs-pager__step--next is-disabled" aria-hidden="true">
            <span>{{ $t('pagination.next') }}</span>
            <ArrowIcon class-name="fs-pager__arrow" />
        </span>
    </nav>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import ArrowIcon from '@/components/ui/ArrowIcon.vue';
import type { Pagination } from '@/types/content';

/**
 * Previous / next pager for paginated public listings. The server only sends
 * neighbour URLs, so the middle shows the position instead of page numbers.
 */
export default defineComponent({
    name: 'ContentPagination',
    components: { Link, ArrowIcon },
    props: {
        pagination: { type: Object as PropType<Pagination>, required: true },
        label: { type: String, default: '' },
    },
});
</script>
