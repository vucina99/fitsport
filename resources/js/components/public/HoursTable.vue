<template>
    <table class="fs-hours">
        <caption class="visually-hidden">
            {{
                $t('locations.hours')
            }}
        </caption>
        <tbody>
            <tr v-for="row in hours" :key="row.day" :class="{ 'is-today': row.today }">
                <th scope="row">
                    {{ row.label }}
                    <span v-if="row.today" class="visually-hidden">({{ $t('today') }})</span>
                </th>
                <td>
                    <template v-if="row.closed">{{ $t('locations.closed') }}</template>
                    <template v-else>{{ row.opens }}-{{ row.closes }}</template>
                </td>
            </tr>
        </tbody>
    </table>
</template>

<script lang="ts">
import { defineComponent, type PropType } from 'vue';
import type { HourRow } from '@/types/content';

export default defineComponent({
    name: 'HoursTable',
    props: {
        hours: { type: Array as PropType<HourRow[]>, required: true },
    },
});
</script>
