<template>
    <AdminLayout :title="message.subject || 'Poruka'">
        <template #actions>
            <Link :href="$route('admin.messages.index')" class="adm-btn adm-btn--ghost">Nazad na poruke</Link>
        </template>

        <div class="row g-3">
            <div class="col-xl-8">
                <article class="adm-card" aria-labelledby="message-heading">
                    <h2 id="message-heading">Poruka od {{ message.name }}</h2>
                    <p class="adm-message-body">{{ message.body }}</p>
                </article>
            </div>
            <div class="col-xl-4">
                <section class="adm-card" aria-labelledby="sender-heading">
                    <h2 id="sender-heading">Pošiljalac</h2>
                    <dl class="mb-0">
                        <dt>Ime</dt>
                        <dd>{{ message.name }}</dd>
                        <dt>E-pošta</dt>
                        <dd>
                            <a :href="`mailto:${message.email}`">{{ message.email }}</a>
                        </dd>
                        <template v-if="message.phone">
                            <dt>Telefon</dt>
                            <dd>
                                <a :href="`tel:${message.phone}`">{{ message.phone }}</a>
                            </dd>
                        </template>
                        <dt>Lokacija</dt>
                        <dd>{{ message.location || 'Nije navedena' }}</dd>
                        <dt>Jezik forme</dt>
                        <dd>{{ message.locale === 'en' ? 'Engleski' : 'Srpski' }}</dd>
                        <dt>Primljeno</dt>
                        <dd class="tabular">{{ message.received_at }}</dd>
                        <dt>Saglasnost za obradu podataka</dt>
                        <dd class="tabular">{{ message.consent_at }}</dd>
                        <dt>Status</dt>
                        <dd><StatusPill :status="message.status" /></dd>
                    </dl>
                </section>

                <section class="adm-card mt-3" aria-labelledby="actions-heading">
                    <h2 id="actions-heading">Radnje</h2>
                    <div class="d-flex flex-wrap gap-2">
                        <button
                            v-if="message.status !== 'archived'"
                            type="button"
                            class="adm-btn adm-btn--ghost"
                            :disabled="processing"
                            @click="archive"
                        >
                            Arhiviraj
                        </button>
                        <ConfirmAction
                            label="Trajno obriši"
                            title="Brisanje poruke"
                            message="Poruka i lični podaci pošiljaoca biće trajno obrisani (na primer na zahtev za brisanje podataka). Ova radnja se ne može poništiti."
                            confirm-label="Obriši"
                            button-class="adm-btn adm-btn--danger"
                            :url="$route('admin.messages.destroy', message.id)"
                        />
                    </div>
                    <p class="small text-muted mt-3 mb-0">
                        Poruke se automatski brišu {{ retentionMonths }} meseci nakon prijema. U dnevnik aktivnosti se
                        ne upisuje sadržaj poruke.
                    </p>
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

interface MessageDetail {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    subject: string | null;
    body: string;
    location: string | null;
    locale: string;
    status: string;
    received_at: string | null;
    read_at: string | null;
    consent_at: string | null;
}

export default defineComponent({
    name: 'AdminMessageShow',
    components: { AdminLayout, ConfirmAction, Link, StatusPill },
    props: {
        message: { type: Object as PropType<MessageDetail>, required: true },
        retentionMonths: { type: Number, required: true },
    },
    data() {
        return { processing: false };
    },
    methods: {
        archive(): void {
            router.post(
                this.$route('admin.messages.archive', this.message.id),
                {},
                {
                    onStart: () => (this.processing = true),
                    onFinish: () => (this.processing = false),
                },
            );
        },
    },
});
</script>

<style scoped>
.adm-message-body {
    margin: 0;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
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
