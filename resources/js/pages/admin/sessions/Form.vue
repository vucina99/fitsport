<template>
    <AdminLayout :title="session ? 'Izmena termina' : 'Novi termin'">
        <template #actions>
            <Link :href="backUrl" class="adm-btn adm-btn--ghost">Nazad na raspored</Link>
        </template>

        <div v-if="session" class="d-flex flex-wrap gap-2 align-items-center mb-3">
            <span class="fw-bold">{{ session.summary }}</span>
            <span v-if="session.status === 'cancelled'" class="adm-pill adm-pill--alert">Otkazano</span>
            <span v-if="session.is_demo" class="adm-pill adm-pill--demo">DEMO</span>
            <span v-if="session.is_full" class="adm-pill adm-pill--warn">Popunjeno</span>
            <span v-if="session.series" class="adm-pill"
                >Serija, {{ session.future_in_series }} termina od ovog nadalje</span
            >
            <span v-if="session.past" class="adm-pill">Prošao termin</span>
        </div>

        <form class="adm-form row g-3" novalidate @submit.prevent="submit">
            <div class="col-xl-8">
                <section class="adm-card">
                    <h2>Termin</h2>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="location"
                                >Lokacija <span class="text-danger" aria-hidden="true">*</span></label
                            >
                            <select
                                id="location"
                                v-model="form.location_id"
                                class="form-select"
                                :class="{ 'is-invalid': errors.location_id }"
                                required
                            >
                                <option :value="null" disabled>Izaberite lokaciju</option>
                                <option v-for="item in locations" :key="item.id" :value="item.id">
                                    {{ item.name
                                    }}{{ item.is_demo && !item.is_verified ? ' (DEMO, nije verifikovana)' : '' }}
                                </option>
                            </select>
                            <div v-if="errors.location_id" class="invalid-feedback">{{ errors.location_id }}</div>
                            <div v-else-if="demoLocationWarning" class="form-text text-danger">
                                Ova lokacija je DEMO i nije verifikovana. Termin mora biti označen kao DEMO.
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="type"
                                >Program <span class="text-danger" aria-hidden="true">*</span></label
                            >
                            <select
                                id="type"
                                v-model="form.training_type_id"
                                class="form-select"
                                :class="{ 'is-invalid': errors.training_type_id }"
                                required
                                @change="applyTypeDuration"
                            >
                                <option :value="null" disabled>Izaberite program</option>
                                <option v-for="item in types" :key="item.id" :value="item.id">
                                    {{ item.name }}{{ item.published ? '' : ' (nacrt)' }}
                                </option>
                            </select>
                            <div v-if="errors.training_type_id" class="invalid-feedback">
                                {{ errors.training_type_id }}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="trainer">Trener</label>
                            <select
                                id="trainer"
                                v-model="form.trainer_id"
                                class="form-select"
                                :class="{ 'is-invalid': errors.trainer_id }"
                            >
                                <option :value="null">Bez trenera</option>
                                <option v-for="item in trainers" :key="item.id" :value="item.id">
                                    {{ item.name }}{{ item.is_demo ? ' (DEMO)' : '' }}
                                </option>
                            </select>
                            <div v-if="errors.trainer_id" class="invalid-feedback">{{ errors.trainer_id }}</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="capacity">Kapacitet</label>
                            <input
                                id="capacity"
                                v-model.number="form.capacity"
                                type="number"
                                min="1"
                                max="500"
                                class="form-control"
                                :class="{ 'is-invalid': errors.capacity }"
                            />
                            <div v-if="errors.capacity" class="invalid-feedback">{{ errors.capacity }}</div>
                            <div v-else class="form-text">Prazno ako kapacitet nije ograničen ili nije poznat.</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="date"
                                >Datum <span class="text-danger" aria-hidden="true">*</span></label
                            >
                            <input
                                id="date"
                                v-model="form.date"
                                type="date"
                                class="form-control"
                                :disabled="dateLocked"
                                :class="{ 'is-invalid': errors.date }"
                                required
                                aria-describedby="date-help"
                            />
                            <div v-if="errors.date" class="invalid-feedback">{{ errors.date }}</div>
                            <div v-else id="date-help" class="form-text">
                                {{
                                    dateLocked
                                        ? 'Serija zadržava svoje dane u nedelji.'
                                        : 'Prošli datum je dozvoljen samo za DEMO termine.'
                                }}
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="start"
                                >Početak <span class="text-danger" aria-hidden="true">*</span></label
                            >
                            <input
                                id="start"
                                v-model="form.start_time"
                                type="time"
                                step="300"
                                class="form-control"
                                :class="{ 'is-invalid': errors.start_time }"
                                required
                            />
                            <div v-if="errors.start_time" class="invalid-feedback">{{ errors.start_time }}</div>
                            <div v-else class="form-text">Lokalno vreme ({{ timezone }}).</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="duration"
                                >Trajanje (min) <span class="text-danger" aria-hidden="true">*</span></label
                            >
                            <input
                                id="duration"
                                v-model.number="form.duration_minutes"
                                type="number"
                                min="15"
                                max="240"
                                step="5"
                                class="form-control"
                                :class="{ 'is-invalid': errors.duration_minutes }"
                                required
                            />
                            <div v-if="errors.duration_minutes" class="invalid-feedback">
                                {{ errors.duration_minutes }}
                            </div>
                            <div v-else-if="endTime" class="form-text">Završetak u {{ endTime }}.</div>
                        </div>
                        <div v-if="!session" class="col-md-6">
                            <label class="form-label" for="repeat">Ponavljaj svake nedelje do</label>
                            <input
                                id="repeat"
                                v-model="form.repeat_until"
                                type="date"
                                class="form-control"
                                :min="form.date || undefined"
                                :class="{ 'is-invalid': errors.repeat_until }"
                            />
                            <div v-if="errors.repeat_until" class="invalid-feedback">{{ errors.repeat_until }}</div>
                            <div v-else class="form-text">
                                Prazno za jedan termin. Najviše {{ maxSeriesWeeks }} termina u seriji. Vreme ostaje isto
                                i posle promene računanja vremena.
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input id="demo" v-model="form.is_demo" class="form-check-input" type="checkbox" />
                                <label class="form-check-label" for="demo"
                                    >DEMO termin (primer, nije stvarni raspored)</label
                                >
                            </div>
                            <div v-if="session" class="form-check mt-2">
                                <input id="full" v-model="form.is_full" class="form-check-input" type="checkbox" />
                                <label class="form-check-label" for="full">Popunjeno</label>
                            </div>
                        </div>
                    </div>
                </section>
                <section class="adm-card">
                    <h2>Napomena za posetioce</h2>
                    <TranslatableField
                        id="note"
                        v-model="form.note"
                        name="note"
                        label="Napomena"
                        type="textarea"
                        :rows="2"
                        :errors="errors"
                        :maxlength="300"
                        hint="Ako unesete srpsku napomenu, unesite i englesku."
                    />
                </section>
            </div>
            <div class="col-xl-4">
                <section v-if="session && session.series" class="adm-card">
                    <h2>Na šta se izmena odnosi</h2>
                    <fieldset>
                        <legend class="visually-hidden">Obim izmene</legend>
                        <div class="form-check">
                            <input
                                id="scope-single"
                                v-model="form.scope"
                                class="form-check-input"
                                type="radio"
                                value="single"
                            />
                            <label class="form-check-label" for="scope-single">Samo ovaj termin</label>
                        </div>
                        <div class="form-check">
                            <input
                                id="scope-future"
                                v-model="form.scope"
                                class="form-check-input"
                                type="radio"
                                value="future"
                            />
                            <label class="form-check-label" for="scope-future"
                                >Ovaj i sledeći u seriji ({{ session.future_in_series }})</label
                            >
                        </div>
                    </fieldset>
                    <div v-if="errors.scope" class="text-danger small mt-1" role="alert">{{ errors.scope }}</div>
                </section>
                <div class="d-flex gap-2" :class="{ 'mt-3': session && session.series }">
                    <button type="submit" class="adm-btn adm-btn--primary" :disabled="processing">
                        {{ processing ? 'Čuvanje...' : 'Sačuvaj' }}
                    </button>
                </div>

                <section
                    v-if="session && session.status === 'scheduled'"
                    class="adm-card mt-3"
                    aria-labelledby="cancel-title"
                >
                    <h2 id="cancel-title">Otkazivanje</h2>
                    <p class="small text-muted">
                        Otkazan termin ostaje vidljiv u javnom rasporedu sa oznakom i razlogom.
                    </p>
                    <div class="d-grid gap-2">
                        <div>
                            <label class="form-label" for="reason-sr"
                                >Razlog (SR) <span class="text-danger" aria-hidden="true">*</span></label
                            >
                            <input
                                id="reason-sr"
                                v-model="cancel.reason_sr"
                                type="text"
                                class="form-control"
                                maxlength="300"
                                lang="sr-Latn"
                                :class="{ 'is-invalid': errors.reason_sr }"
                            />
                            <div v-if="errors.reason_sr" class="invalid-feedback">{{ errors.reason_sr }}</div>
                        </div>
                        <div>
                            <label class="form-label" for="reason-en">Razlog (EN)</label>
                            <input
                                id="reason-en"
                                v-model="cancel.reason_en"
                                type="text"
                                class="form-control"
                                maxlength="300"
                                lang="en"
                                :class="{ 'is-invalid': errors.reason_en }"
                            />
                        </div>
                        <button
                            type="button"
                            class="adm-btn adm-btn--danger"
                            :disabled="processing || !cancel.reason_sr.trim()"
                            @click="cancelSession"
                        >
                            Otkaži termin
                        </button>
                    </div>
                </section>

                <section
                    v-if="session && session.status === 'cancelled'"
                    class="adm-card mt-3"
                    aria-labelledby="reinstate-title"
                >
                    <h2 id="reinstate-title">Termin je otkazan</h2>
                    <p v-if="session.cancellation_reason.sr" class="small mb-1">
                        Razlog: {{ session.cancellation_reason.sr }}
                    </p>
                    <p v-if="session.cancellation_reason.en" class="small text-muted">
                        EN: {{ session.cancellation_reason.en }}
                    </p>
                    <ConfirmAction
                        label="Vrati termin"
                        title="Vraćanje termina"
                        message="Vratiti termin u raspored? Razlog otkazivanja će biti obrisan."
                        confirm-label="Vrati termin"
                        method="post"
                        :danger="false"
                        button-class="adm-btn adm-btn--ghost"
                        :url="$route('admin.sessions.reinstate', session.id)"
                    />
                </section>

                <section v-if="session" class="adm-card mt-3" aria-labelledby="delete-title">
                    <h2 id="delete-title">Brisanje</h2>
                    <p class="small text-muted">
                        Brisanje uklanja termin bez traga. Za privremenu promenu koristite otkazivanje.
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        <ConfirmAction
                            label="Obriši ovaj termin"
                            title="Brisanje termina"
                            :message="`Obrisati termin: ${session.summary}?`"
                            confirm-label="Obriši"
                            :data="{ scope: 'single' }"
                            :url="$route('admin.sessions.destroy', session.id)"
                        />
                        <ConfirmAction
                            v-if="session.series && session.future_in_series > 1"
                            label="Obriši ovaj i sledeće"
                            title="Brisanje dela serije"
                            :message="`Obrisati ovaj termin i sve sledeće u seriji (${session.future_in_series} termina)? Raniji termini ostaju.`"
                            confirm-label="Obriši termine"
                            :data="{ scope: 'future' }"
                            :url="$route('admin.sessions.destroy', session.id)"
                        />
                    </div>
                </section>
            </div>
        </form>
    </AdminLayout>
</template>

<script lang="ts">
import type { RequestPayload } from '@inertiajs/core';
import { Link, router } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import ConfirmAction from '@/components/admin/ConfirmAction.vue';
import TranslatableField, { type Translations } from '@/components/admin/TranslatableField.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';

interface SessionPayload {
    id: number;
    location_id: number;
    training_type_id: number;
    trainer_id: number | null;
    date: string;
    start_time: string;
    duration_minutes: number;
    capacity: number | null;
    is_full: boolean;
    is_demo: boolean;
    note: Translations;
    status: string;
    cancellation_reason: Translations;
    series: boolean;
    future_in_series: number;
    past: boolean;
    week: string;
    summary: string;
}

interface LocationOption {
    id: number;
    name: string;
    is_demo: boolean;
    is_verified: boolean;
}

interface TypeOption {
    id: number;
    name: string;
    duration_minutes: number;
    published: boolean;
}

export default defineComponent({
    name: 'AdminSessionForm',
    components: { AdminLayout, ConfirmAction, Link, TranslatableField },
    props: {
        session: { type: Object as PropType<SessionPayload | null>, default: null },
        defaults: { type: Object as PropType<{ date: string; location_id: number | null } | null>, default: null },
        locations: { type: Array as PropType<LocationOption[]>, required: true },
        types: { type: Array as PropType<TypeOption[]>, required: true },
        trainers: { type: Array as PropType<{ id: number; name: string; is_demo: boolean }[]>, required: true },
        maxSeriesWeeks: { type: Number, default: 52 },
        timezone: { type: String, default: 'Europe/Belgrade' },
    },
    data() {
        const s = this.session;
        return {
            processing: false,
            form: {
                location_id: s?.location_id ?? this.defaults?.location_id ?? null,
                training_type_id: s?.training_type_id ?? null,
                trainer_id: s?.trainer_id ?? null,
                date: s?.date ?? this.defaults?.date ?? '',
                start_time: s?.start_time ?? '18:00',
                duration_minutes: s?.duration_minutes ?? 60,
                capacity: s?.capacity ?? null,
                is_demo: s?.is_demo ?? false,
                is_full: s?.is_full ?? false,
                note: { sr: s?.note.sr ?? '', en: s?.note.en ?? '' } as Translations,
                repeat_until: '',
                scope: 'single',
            },
            cancel: { reason_sr: '', reason_en: '' },
        };
    },
    computed: {
        errors(): Record<string, string> {
            return (this.$page.props.errors ?? {}) as Record<string, string>;
        },
        dateLocked(): boolean {
            return Boolean(this.session?.series) && this.form.scope === 'future';
        },
        demoLocationWarning(): boolean {
            const l = this.locations.find((item) => item.id === this.form.location_id);
            return Boolean(l && l.is_demo && !l.is_verified && !this.form.is_demo);
        },
        endTime(): string {
            const match = /^(\d{2}):(\d{2})$/.exec(this.form.start_time);
            const duration = Number(this.form.duration_minutes);
            if (!match || !duration) return '';
            const total = Number(match[1]) * 60 + Number(match[2]) + duration;
            if (total > 24 * 60) return 'posle ponoći (nije dozvoljeno)';
            return `${String(Math.floor(total / 60) % 24).padStart(2, '0')}:${String(total % 60).padStart(2, '0')}`;
        },
        backUrl(): string {
            return this.$route('admin.sessions.index', this.session ? { week: this.session.week } : {});
        },
    },
    methods: {
        applyTypeDuration(): void {
            if (this.session) return;
            const type = this.types.find((t) => t.id === this.form.training_type_id);
            if (type) this.form.duration_minutes = type.duration_minutes;
        },
        payload(): RequestPayload {
            const note = this.form.note.sr || this.form.note.en ? this.form.note : { sr: null, en: null };
            const data: Record<string, string | number | boolean | null | Translations> = {
                location_id: this.form.location_id,
                training_type_id: this.form.training_type_id,
                trainer_id: this.form.trainer_id,
                date: this.form.date,
                start_time: this.form.start_time,
                duration_minutes: this.form.duration_minutes,
                capacity: this.form.capacity === null || String(this.form.capacity) === '' ? null : this.form.capacity,
                is_demo: this.form.is_demo,
                note,
            };
            if (this.session) {
                data.is_full = this.form.is_full;
                data.scope = this.session.series ? this.form.scope : 'single';
            } else {
                data.repeat_until = this.form.repeat_until || null;
            }
            return data;
        },
        submit(): void {
            const options = {
                preserveScroll: true,
                onStart: () => (this.processing = true),
                onFinish: () => (this.processing = false),
            };
            if (this.session) {
                router.put(this.$route('admin.sessions.update', this.session.id), this.payload(), options);
            } else {
                router.post(this.$route('admin.sessions.store'), this.payload(), options);
            }
        },
        cancelSession(): void {
            if (!this.session) return;
            router.post(
                this.$route('admin.sessions.cancel', this.session.id),
                { reason_sr: this.cancel.reason_sr, reason_en: this.cancel.reason_en || null },
                {
                    preserveScroll: true,
                    onStart: () => (this.processing = true),
                    onFinish: () => (this.processing = false),
                    onSuccess: () => (this.cancel = { reason_sr: '', reason_en: '' }),
                },
            );
        },
    },
});
</script>
