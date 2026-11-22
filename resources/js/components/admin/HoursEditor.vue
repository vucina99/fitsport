<template>
    <div class="adm-table-wrap">
        <table class="adm-table adm-hours">
            <caption class="visually-hidden">
                Radno vreme po danima (vreme u Beogradu)
            </caption>
            <thead>
                <tr>
                    <th scope="col">Dan</th>
                    <th scope="col">Zatvoreno</th>
                    <th scope="col">Otvara</th>
                    <th scope="col">Zatvara</th>
                    <th scope="col">Napomena SR</th>
                    <th scope="col">Napomena EN</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(row, index) in modelValue" :key="row.day_of_week">
                    <th scope="row">{{ row.label }}</th>
                    <td>
                        <input
                            :id="`${id}-${index}-closed`"
                            class="form-check-input"
                            type="checkbox"
                            :checked="row.is_closed"
                            :aria-label="`${row.label}: zatvoreno`"
                            @change="update(index, { is_closed: ($event.target as HTMLInputElement).checked })"
                        />
                    </td>
                    <td>
                        <input
                            type="time"
                            class="form-control form-control-sm"
                            :class="{ 'is-invalid': error(index, 'opens_at') }"
                            :disabled="row.is_closed"
                            :value="row.opens_at ?? ''"
                            :aria-label="`${row.label}: otvara`"
                            :aria-describedby="error(index, 'opens_at') ? `${id}-${index}-opens-err` : undefined"
                            @input="update(index, { opens_at: ($event.target as HTMLInputElement).value || null })"
                        />
                        <div v-if="error(index, 'opens_at')" :id="`${id}-${index}-opens-err`" class="invalid-feedback">
                            {{ error(index, 'opens_at') }}
                        </div>
                    </td>
                    <td>
                        <input
                            type="time"
                            class="form-control form-control-sm"
                            :class="{ 'is-invalid': error(index, 'closes_at') }"
                            :disabled="row.is_closed"
                            :value="row.closes_at ?? ''"
                            :aria-label="`${row.label}: zatvara`"
                            :aria-describedby="error(index, 'closes_at') ? `${id}-${index}-closes-err` : undefined"
                            @input="update(index, { closes_at: ($event.target as HTMLInputElement).value || null })"
                        />
                        <div
                            v-if="error(index, 'closes_at')"
                            :id="`${id}-${index}-closes-err`"
                            class="invalid-feedback"
                        >
                            {{ error(index, 'closes_at') }}
                        </div>
                    </td>
                    <td>
                        <input
                            type="text"
                            class="form-control form-control-sm"
                            maxlength="120"
                            lang="sr-Latn"
                            :value="row.note.sr"
                            :aria-label="`${row.label}: napomena na srpskom`"
                            @input="
                                update(index, { note: { ...row.note, sr: ($event.target as HTMLInputElement).value } })
                            "
                        />
                    </td>
                    <td>
                        <input
                            type="text"
                            class="form-control form-control-sm"
                            maxlength="120"
                            lang="en"
                            :value="row.note.en"
                            :aria-label="`${row.label}: napomena na engleskom`"
                            @input="
                                update(index, { note: { ...row.note, en: ($event.target as HTMLInputElement).value } })
                            "
                        />
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>

<script lang="ts">
import { defineComponent, type PropType } from 'vue';

export interface HourRow {
    day_of_week: number;
    label: string;
    is_closed: boolean;
    opens_at: string | null;
    closes_at: string | null;
    note: { sr: string; en: string };
}

/**
 * Seven-day opening hours grid. Times are Europe/Belgrade wall-clock time.
 * Errors are read from keys like "hours.2.closes_at".
 */
export default defineComponent({
    name: 'HoursEditor',
    props: {
        id: { type: String, default: 'hours' },
        modelValue: { type: Array as PropType<HourRow[]>, required: true },
        errors: { type: Object as PropType<Record<string, string>>, default: () => ({}) },
    },
    emits: ['update:modelValue'],
    methods: {
        update(index: number, patch: Partial<HourRow>): void {
            const rows = this.modelValue.map((row, i) => (i === index ? { ...row, ...patch } : row));
            this.$emit('update:modelValue', rows);
        },
        error(index: number, field: 'opens_at' | 'closes_at'): string | undefined {
            return this.errors[`hours.${index}.${field}`];
        },
    },
});
</script>
