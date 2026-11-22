<template>
    <AdminLayout title="Moj nalog">
        <form class="adm-form row g-3" novalidate @submit.prevent="submit">
            <div class="col-xl-6">
                <section class="adm-card">
                    <h2>Podaci</h2>
                    <div class="d-grid gap-3">
                        <div>
                            <label class="form-label" for="name">Ime i prezime</label>
                            <input
                                id="name"
                                v-model="form.name"
                                type="text"
                                class="form-control"
                                :class="{ 'is-invalid': errors.name }"
                                maxlength="120"
                                autocomplete="name"
                                required
                                :aria-describedby="errors.name ? 'name-error' : undefined"
                            />
                            <div v-if="errors.name" id="name-error" class="invalid-feedback">{{ errors.name }}</div>
                        </div>
                        <dl class="row small mb-0">
                            <dt class="col-sm-5">Mejl adresa</dt>
                            <dd class="col-sm-7 text-break">{{ account.email }}</dd>
                            <dt class="col-sm-5">Uloga</dt>
                            <dd class="col-sm-7">{{ account.role_label }}</dd>
                            <dt class="col-sm-5">Poslednja prijava</dt>
                            <dd class="col-sm-7 tabular mb-0">{{ account.last_login || 'Nikada' }}</dd>
                        </dl>
                        <p class="form-text mb-0">Mejl adresu i ulogu menja administrator u modulu Korisnici.</p>
                    </div>
                </section>
            </div>

            <div class="col-xl-6">
                <section class="adm-card">
                    <h2>Promena lozinke</h2>
                    <p id="password-help" class="form-text mt-0">
                        Popunite samo ako menjate lozinku. Nova lozinka mora imati najmanje {{ minPassword }} znakova.
                        Ostale prijave ovog naloga se tada prekidaju.
                    </p>
                    <div class="d-grid gap-3">
                        <div>
                            <label class="form-label" for="current_password">Trenutna lozinka</label>
                            <input
                                id="current_password"
                                v-model="form.current_password"
                                type="password"
                                class="form-control"
                                :class="{ 'is-invalid': errors.current_password }"
                                autocomplete="current-password"
                                :aria-describedby="errors.current_password ? 'current-error' : undefined"
                            />
                            <div v-if="errors.current_password" id="current-error" class="invalid-feedback">
                                {{ errors.current_password }}
                            </div>
                        </div>
                        <div>
                            <label class="form-label" for="password">Nova lozinka</label>
                            <input
                                id="password"
                                v-model="form.password"
                                type="password"
                                class="form-control"
                                :class="{ 'is-invalid': errors.password }"
                                autocomplete="new-password"
                                :minlength="minPassword"
                                :aria-describedby="errors.password ? 'password-error password-help' : 'password-help'"
                            />
                            <div v-if="errors.password" id="password-error" class="invalid-feedback">
                                {{ errors.password }}
                            </div>
                        </div>
                        <div>
                            <label class="form-label" for="password_confirmation">Ponovite novu lozinku</label>
                            <input
                                id="password_confirmation"
                                v-model="form.password_confirmation"
                                type="password"
                                class="form-control"
                                autocomplete="new-password"
                            />
                        </div>
                    </div>
                </section>

                <div class="d-flex gap-2 mt-3">
                    <button type="submit" class="adm-btn adm-btn--primary" :disabled="processing">
                        {{ processing ? 'Čuvanje...' : 'Sačuvaj' }}
                    </button>
                </div>
            </div>
        </form>
    </AdminLayout>
</template>

<script lang="ts">
import { router } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AdminLayout from '@/layouts/AdminLayout.vue';

interface OwnAccount {
    name: string;
    email: string;
    role_label: string;
    last_login: string | null;
}

export default defineComponent({
    name: 'AdminAccountEdit',
    components: { AdminLayout },
    props: {
        account: { type: Object as PropType<OwnAccount>, required: true },
        minPassword: { type: Number, default: 12 },
    },
    data() {
        return {
            processing: false,
            form: {
                name: this.account.name,
                current_password: '',
                password: '',
                password_confirmation: '',
            },
        };
    },
    computed: {
        errors(): Record<string, string> {
            return (this.$page.props.errors ?? {}) as Record<string, string>;
        },
    },
    methods: {
        submit(): void {
            router.put(this.$route('admin.account.update'), this.form, {
                preserveScroll: true,
                onStart: () => (this.processing = true),
                onFinish: () => {
                    this.processing = false;
                    // Passwords never stay in the page state after a request.
                    this.form.current_password = '';
                    this.form.password = '';
                    this.form.password_confirmation = '';
                },
            });
        },
    },
});
</script>
