<template>
    <AdminLayout :title="`${complaint.type_label} ${complaint.reference}`">
        <template #actions>
            <Link :href="$route('admin.complaints.index')" class="adm-btn adm-btn--ghost">Nazad na listu</Link>
        </template>

        <div class="row g-3">
            <div class="col-xl-8">
                <article class="adm-card" aria-labelledby="complaint-subject">
                    <p class="d-flex flex-wrap gap-2 mb-2">
                        <StatusPill :status="complaint.status" />
                        <span class="adm-pill" :class="{ 'adm-pill--alert': complaint.priority === 'high' }"
                            >Prioritet: {{ priorityLabel }}</span
                        >
                    </p>
                    <h2 id="complaint-subject">{{ complaint.subject }}</h2>
                    <p class="adm-complaint-body">{{ complaint.body }}</p>
                </article>

                <section class="adm-card mt-3" aria-labelledby="timeline-heading">
                    <h2 id="timeline-heading">Istorija i interne beleške</h2>
                    <p class="small text-muted">Beleške su interne i nikada se ne šalju podnosiocu.</p>
                    <ol v-if="timeline.length" class="adm-timeline list-unstyled mb-0">
                        <li v-for="entry in timeline" :key="entry.id" class="adm-timeline__item">
                            <p class="small text-muted mb-1">
                                <span class="tabular">{{ entry.created_at }}</span>, {{ entry.author }}
                            </p>
                            <p v-if="entry.kind === 'status_change'" class="mb-1 fw-semibold">
                                Status: {{ entry.from || '-' }} &rarr; {{ entry.to }}
                            </p>
                            <p v-if="entry.body" class="adm-complaint-body mb-0">{{ entry.body }}</p>
                        </li>
                    </ol>
                    <p v-else class="adm-empty mb-0">Još nema beležaka ni promena statusa.</p>

                    <form class="adm-form mt-3" novalidate @submit.prevent="addNote">
                        <label class="form-label" for="note-body">Nova interna beleška</label>
                        <textarea
                            id="note-body"
                            v-model="noteBody"
                            class="form-control"
                            :class="{ 'is-invalid': errors.body }"
                            rows="3"
                            maxlength="5000"
                            required
                        ></textarea>
                        <div v-if="errors.body" class="invalid-feedback">{{ errors.body }}</div>
                        <button
                            type="submit"
                            class="adm-btn adm-btn--ghost mt-2"
                            :disabled="processing || !noteBody.trim()"
                        >
                            Dodaj belešku
                        </button>
                    </form>
                </section>
            </div>

            <div class="col-xl-4">
                <section class="adm-card" aria-labelledby="workflow-heading">
                    <h2 id="workflow-heading">Obrada</h2>
                    <form class="adm-form d-grid gap-2" novalidate @submit.prevent="changeStatus">
                        <label class="form-label mb-0" for="status">Status</label>
                        <select
                            id="status"
                            v-model="statusForm.status"
                            class="form-select"
                            :class="{ 'is-invalid': errors.status }"
                        >
                            <option v-for="option in statuses" :key="option.value" :value="option.value">
                                {{ option.label }}
                            </option>
                        </select>
                        <div v-if="errors.status" class="invalid-feedback">{{ errors.status }}</div>
                        <label class="form-label mb-0" for="status-note"
                            >Interna beleška uz promenu (nije obavezna)</label
                        >
                        <textarea
                            id="status-note"
                            v-model="statusForm.note"
                            class="form-control"
                            :class="{ 'is-invalid': errors.note }"
                            rows="2"
                            maxlength="5000"
                        ></textarea>
                        <div v-if="errors.note" class="invalid-feedback">{{ errors.note }}</div>
                        <button type="submit" class="adm-btn adm-btn--primary" :disabled="processing">
                            Sačuvaj status
                        </button>
                    </form>

                    <form
                        class="adm-form d-grid gap-2 mt-3"
                        novalidate
                        @submit.prevent="post('admin.complaints.priority', { priority })"
                    >
                        <label class="form-label mb-0" for="priority">Prioritet</label>
                        <select
                            id="priority"
                            v-model="priority"
                            class="form-select"
                            :class="{ 'is-invalid': errors.priority }"
                        >
                            <option v-for="option in priorities" :key="option.value" :value="option.value">
                                {{ option.label }}
                            </option>
                        </select>
                        <div v-if="errors.priority" class="invalid-feedback">{{ errors.priority }}</div>
                        <button type="submit" class="adm-btn adm-btn--ghost" :disabled="processing">
                            Sačuvaj prioritet
                        </button>
                    </form>

                    <form
                        class="adm-form d-grid gap-2 mt-3"
                        novalidate
                        @submit.prevent="post('admin.complaints.assign', { user_id: assignee })"
                    >
                        <label class="form-label mb-0" for="assignee">Zaduženi administrator</label>
                        <select
                            id="assignee"
                            v-model="assignee"
                            class="form-select"
                            :class="{ 'is-invalid': errors.user_id }"
                        >
                            <option :value="null">Niko</option>
                            <option v-for="admin in admins" :key="admin.id" :value="admin.id">{{ admin.name }}</option>
                        </select>
                        <div v-if="errors.user_id" class="invalid-feedback">{{ errors.user_id }}</div>
                        <button type="submit" class="adm-btn adm-btn--ghost" :disabled="processing">
                            Sačuvaj zaduženje
                        </button>
                    </form>
                </section>

                <section class="adm-card mt-3" aria-labelledby="contact-heading">
                    <h2 id="contact-heading">Podnosilac</h2>
                    <dl class="mb-0">
                        <dt>Ime</dt>
                        <dd>{{ complaint.name || 'Nije navedeno' }}</dd>
                        <dt>E-pošta</dt>
                        <dd>
                            <a :href="`mailto:${complaint.email}?subject=${encodeURIComponent(complaint.reference)}`">{{
                                complaint.email
                            }}</a>
                        </dd>
                        <template v-if="complaint.phone">
                            <dt>Telefon</dt>
                            <dd>
                                <a :href="`tel:${complaint.phone}`">{{ complaint.phone }}</a>
                            </dd>
                        </template>
                        <dt>Lokacija</dt>
                        <dd>{{ complaint.location || 'Nije navedena' }}</dd>
                        <dt>Jezik forme</dt>
                        <dd>{{ complaint.locale === 'en' ? 'Engleski' : 'Srpski' }}</dd>
                        <dt>Primljeno</dt>
                        <dd class="tabular">{{ complaint.received_at }}</dd>
                        <template v-if="complaint.resolved_at">
                            <dt>Rešeno</dt>
                            <dd class="tabular">{{ complaint.resolved_at }}</dd>
                        </template>
                        <dt>Saglasnost za obradu podataka</dt>
                        <dd class="tabular">{{ complaint.consent_at }}</dd>
                    </dl>
                </section>

                <section class="adm-card mt-3" aria-labelledby="privacy-heading">
                    <h2 id="privacy-heading">Zaštita podataka</h2>
                    <p class="small text-muted">
                        Rešeni i zatvoreni zapisi automatski se brišu {{ retentionMonths }} meseci nakon rešavanja.
                        Trajno brisanje odmah koristite za zahtev podnosioca za brisanje podataka.
                    </p>
                    <ConfirmAction
                        label="Trajno obriši"
                        title="Trajno brisanje"
                        :message="`Zapis ${complaint.reference} sa svim beleškama biće trajno obrisan. Ova radnja se ne može poništiti.`"
                        confirm-label="Obriši"
                        button-class="adm-btn adm-btn--danger adm-btn--sm"
                        :url="$route('admin.complaints.destroy', complaint.id)"
                    />
                </section>
            </div>
        </div>
    </AdminLayout>
</template>

<script lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import ConfirmAction from '@/components/admin/ConfirmAction.vue';
import StatusPill from '@/components/admin/StatusPill.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';

interface ComplaintDetail {
    id: number;
    reference: string;
    type: string;
    type_label: string;
    name: string | null;
    email: string;
    phone: string | null;
    location: string | null;
    subject: string;
    body: string;
    locale: string;
    status: string;
    priority: string;
    assigned_to: number | null;
    assignee: string | null;
    received_at: string | null;
    resolved_at: string | null;
    consent_at: string | null;
}

interface TimelineEntry {
    id: number;
    kind: 'note' | 'status_change';
    body: string | null;
    from: string | null;
    to: string | null;
    author: string;
    created_at: string | null;
}

interface Option {
    value: string;
    label: string;
}

export default defineComponent({
    name: 'AdminComplaintShow',
    components: { AdminLayout, ConfirmAction, Link, StatusPill },
    props: {
        complaint: { type: Object as PropType<ComplaintDetail>, required: true },
        timeline: { type: Array as PropType<TimelineEntry[]>, default: () => [] },
        admins: { type: Array as PropType<{ id: number; name: string }[]>, default: () => [] },
        statuses: { type: Array as PropType<Option[]>, required: true },
        priorities: { type: Array as PropType<Option[]>, required: true },
        retentionMonths: { type: Number, required: true },
    },
    data() {
        return {
            processing: false,
            noteBody: '',
            statusForm: { status: this.complaint.status, note: '' },
            priority: this.complaint.priority,
            assignee: this.complaint.assigned_to as number | null,
        };
    },
    computed: {
        errors(): Record<string, string> {
            return (this.$page.props.errors ?? {}) as Record<string, string>;
        },
        priorityLabel(): string {
            return (
                this.priorities.find((option) => option.value === this.complaint.priority)?.label ??
                this.complaint.priority
            );
        },
    },
    methods: {
        post(name: string, data: Record<string, string | number | null>, onSuccess?: () => void): void {
            router.post(this.$route(name, this.complaint.id), data, {
                preserveScroll: true,
                onStart: () => (this.processing = true),
                onFinish: () => (this.processing = false),
                onSuccess: () => onSuccess?.(),
            });
        },
        changeStatus(): void {
            this.post('admin.complaints.status', { ...this.statusForm }, () => (this.statusForm.note = ''));
        },
        addNote(): void {
            this.post('admin.complaints.note', { body: this.noteBody }, () => (this.noteBody = ''));
        },
    },
});
</script>

<style scoped>
.adm-complaint-body {
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}

.adm-timeline__item {
    padding: 0.75rem 0 0.75rem 1rem;
    border-left: 3px solid #d9d9d9;
}

.adm-timeline__item + .adm-timeline__item {
    margin-top: 0.25rem;
}

dt {
    font-size: 0.8rem;
    font-weight: 600;
    color: #555;
}

dd {
    margin-bottom: 0.6rem;
}
</style>
