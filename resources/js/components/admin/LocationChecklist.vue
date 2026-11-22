<template>
    <section class="adm-card" aria-labelledby="loc-checklist-title">
        <h2 id="loc-checklist-title">Šta je još privremeno</h2>
        <p class="small text-muted">
            Lokacija se prikazuje kao stvarna tek kada su sve stavke ispunjene i vlasnik je potvrdio podatke.
            <strong>{{ doneCount }} od {{ items.length }}</strong> ispunjeno.
        </p>
        <ul class="list-unstyled d-grid gap-2 mb-0">
            <li v-for="item in items" :key="item.key" class="d-flex gap-2 align-items-start">
                <span class="adm-pill" :class="item.ok ? 'adm-pill--ok' : 'adm-pill--warn'">{{
                    item.ok ? 'Gotovo' : 'Nedostaje'
                }}</span>
                <span>
                    <span class="d-block fw-semibold">{{ item.label }}</span>
                    <span class="small text-muted">{{ item.detail }}</span>
                    <template v-if="item.link && !item.ok">
                        <br />
                        <a v-if="item.link.startsWith('#')" :href="item.link" class="small">Idi na odeljak</a>
                        <Link v-else :href="item.link" class="small">Otvori listu</Link>
                    </template>
                </span>
            </li>
        </ul>
    </section>
</template>

<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';

export interface ChecklistItem {
    key: string;
    label: string;
    ok: boolean;
    detail: string;
    link: string | null;
}

/**
 * Readiness panel for a location: placeholders that still need real, owner-confirmed data.
 */
export default defineComponent({
    name: 'LocationChecklist',
    components: { Link },
    props: {
        items: { type: Array as PropType<ChecklistItem[]>, required: true },
    },
    computed: {
        doneCount(): number {
            return this.items.filter((item) => item.ok).length;
        },
    },
});
</script>
