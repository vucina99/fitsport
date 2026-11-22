<template>
    <AdminLayout :title="account ? 'Izmena korisnika' : 'Novi korisnik'">
        <template #actions>
            <Link :href="$route('admin.users.index')" class="adm-btn adm-btn--ghost">Nazad na listu</Link>
        </template>

        <div v-if="errors.account" class="alert alert-danger adm-flash" role="alert">{{ errors.account }}</div>

        <form class="adm-form row g-3" novalidate @submit.prevent="submit">
            <div class="col-xl-7">
                <section class="adm-card">
                    <h2>Podaci o nalogu</h2>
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
                                autocomplete="off"
                                required
                                :aria-describedby="errors.name ? 'name-error' : undefined"
                            />
                            <div v-if="errors.name" id="name-error" class="invalid-feedback">{{ errors.name }}</div>
                        </div>
                        <div>
                            <label class="form-label" for="email">Mejl adresa (za prijavu)</label>
                            <input
                                id="email"
                                v-model="form.email"
                                type="email"
                                class="form-control"
                                :class="{ 'is-invalid': errors.email }"
                                maxlength="190"
                                autocomplete="off"
                                required
                                :aria-describedby="errors.email ? 'email-error email-help' : 'email-help'"
                            />
                            <div id="email-help" class="form-text">Čuva se malim slovima.</div>
                            <div v-if="errors.email" id="email-error" class="invalid-feedback">{{ errors.email }}</div>
                        </div>
                    </div>
                </section>

                <section class="adm-card">
                    <fieldset :aria-describedby="roleHelpIds">
                        <legend class="h2">Uloga</legend>
                        <label
                            v-for="role in roles"
                            :key="role.value"
                            class="adm-role-option"
                            :for="`role-${role.value}`"
                        >
                            <input
                                :id="`role-${role.value}`"
                                v-model="form.role"
                                class="form-check-input"
                                type="radio"
                                name="role"
                                :value="role.value"
                                :disabled="roleLocked"
                            />
                            <span>
                                <span class="adm-role-option__label">{{ role.label }}</span>
                                <span class="adm-role-option__text">{{ role.description }}</span>
                            </span>
                        </label>
                        <p v-if="account?.role_locked" id="role-locked" class="form-text mb-0 mt-2">
                            {{ account.role_locked }}
                        </p>
                        <p v-if="errors.role" id="role-error" class="text-danger small mb-0 mt-2" role="alert">
                            {{ errors.role }}
                        </p>
                    </fieldset>
                </section>
            </div>

            <div class="col-xl-5">
                <section class="adm-card">
                    <h2>Pristup</h2>
                    <div class="form-check">
                        <input
                            id="is_active"
                            v-model="form.is_active"
                            class="form-check-input"
                            type="checkbox"
                            :class="{ 'is-invalid': errors.is_active }"
                            :disabled="activeLocked"
                            :aria-describedby="activeHelpIds"
                        />
                        <label class="form-check-label" for="is_active">Nalog je aktivan</label>
                    </div>
                    <p id="active-help" class="form-text mb-0">
                        Neaktivan korisnik ne može da se prijavi, a postojeća sesija se prekida pri sledećem zahtevu.
                    </p>
                    <p v-if="activeLocked && account?.active_locked" id="active-locked" class="form-text mb-0">
                        {{ account.active_locked }}
                    </p>
                    <p v-if="errors.is_active" id="active-error" class="text-danger small mb-0" role="alert">
                        {{ errors.is_active }}
                    </p>

                    <dl v-if="account" class="row small mb-0 mt-3">
                        <dt class="col-6">Poslednja prijava</dt>
                        <dd class="col-6 tabular">{{ account.last_login || 'Nikada' }}</dd>
                        <dt class="col-6">Nalog kreiran</dt>
                        <dd class="col-6 tabular mb-0">{{ account.created || '-' }}</dd>
                    </dl>
                </section>

                <section class="adm-card">
                    <h2>{{ account ? 'Nova lozinka' : 'Lozinka' }}</h2>
                    <p id="password-help" class="form-text mt-0">
                        Najmanje {{ minPassword }} znakova.
                        <template v-if="account">Ostavite prazno da lozinka ostane ista.</template>
                        Lozinku korisniku prenesite lično, ne mejlom.
                    </p>
                    <div class="d-grid gap-3">
                        <div>
                            <label class="form-label" for="password">Lozinka</label>
                            <input
                                id="password"
                                v-model="form.password"
                                type="password"
                                class="form-control"
                                :class="{ 'is-invalid': errors.password }"
                                autocomplete="new-password"
                                :minlength="minPassword"
                                :required="!account"
                                :aria-describedby="errors.password ? 'password-error password-help' : 'password-help'"
                            />
                            <div v-if="errors.password" id="password-error" class="invalid-feedback">
                                {{ errors.password }}
                            </div>
                        </div>
                        <div>
                            <label class="form-label" for="password_confirmation">Ponovite lozinku</label>
                            <input
                                id="password_confirmation"
                                v-model="form.password_confirmation"
                                type="password"
                                class="form-control"
                                autocomplete="new-password"
                                :required="!account"
                            />
                        </div>
                    </div>
                </section>

                <div class="d-flex gap-2 mt-3">
                    <button type="submit" class="adm-btn adm-btn--primary" :disabled="processing">
                        {{ processing ? 'Čuvanje...' : account ? 'Sačuvaj izmene' : 'Kreiraj nalog' }}
                    </button>
                </div>
            </div>
        </form>
    </AdminLayout>
</template>

<script lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AdminLayout from '@/layouts/AdminLayout.vue';

interface RoleOption {
    value: string;
    label: string;
    description: string;
}

interface AccountPayload {
    id: number;
    name: string;
    email: string;
    role: string | null;
    is_active: boolean;
    last_login: string | null;
    created: string | null;
    is_self: boolean;
    role_locked: string | null;
    active_locked: string | null;
}

export default defineComponent({
    name: 'AdminUserForm',
    components: { AdminLayout, Link },
    props: {
        account: { type: Object as PropType<AccountPayload | null>, default: null },
        roles: { type: Array as PropType<RoleOption[]>, required: true },
        minPassword: { type: Number, default: 12 },
    },
    data() {
        return {
            processing: false,
            form: {
                name: this.account?.name ?? '',
                email: this.account?.email ?? '',
                // New accounts start with the least privileged role.
                role: this.account ? (this.account.role ?? '') : 'reception',
                is_active: this.account?.is_active ?? true,
                password: '',
                password_confirmation: '',
            },
        };
    },
    computed: {
        errors(): Record<string, string> {
            return (this.$page.props.errors ?? {}) as Record<string, string>;
        },
        roleLocked(): boolean {
            return Boolean(this.account?.role_locked);
        },
        activeLocked(): boolean {
            return Boolean(this.account?.active_locked);
        },
        roleHelpIds(): string | undefined {
            const ids = [this.account?.role_locked ? 'role-locked' : '', this.errors.role ? 'role-error' : ''];
            return ids.filter(Boolean).join(' ') || undefined;
        },
        activeHelpIds(): string {
            const ids = [
                'active-help',
                this.activeLocked ? 'active-locked' : '',
                this.errors.is_active ? 'active-error' : '',
            ];
            return ids.filter(Boolean).join(' ');
        },
    },
    methods: {
        submit(): void {
            const options = {
                preserveScroll: true,
                onStart: () => (this.processing = true),
                onFinish: () => {
                    this.processing = false;
                    // Passwords never stay in the page state after a request.
                    this.form.password = '';
                    this.form.password_confirmation = '';
                },
            };
            if (this.account) {
                router.put(this.$route('admin.users.update', this.account.id), this.form, options);
            } else {
                router.post(this.$route('admin.users.store'), this.form, options);
            }
        },
    },
});
</script>
