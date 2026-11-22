<template>
    <div class="adm-login">
        <Head>
            <title>Prijava | Fit Sport CMS</title>
            <meta head-key="robots" name="robots" content="noindex, nofollow" />
        </Head>
        <main class="adm-login__card">
            <img src="/img/brand/logo-color-320.webp" alt="Fit Sport" width="150" height="58" />
            <h1>Prijava za administratore</h1>
            <form class="adm-form d-grid gap-3" novalidate @submit.prevent="submit">
                <div v-if="errors.email" class="alert alert-danger mb-0" role="alert">{{ errors.email }}</div>
                <div>
                    <label class="form-label" for="email">Mejl adresa</label>
                    <input
                        id="email"
                        v-model="form.email"
                        type="email"
                        class="form-control"
                        :class="{ 'is-invalid': errors.email }"
                        autocomplete="username"
                        required
                        autofocus
                    />
                </div>
                <div>
                    <label class="form-label" for="password">Lozinka</label>
                    <input
                        id="password"
                        v-model="form.password"
                        type="password"
                        class="form-control"
                        :class="{ 'is-invalid': errors.password }"
                        autocomplete="current-password"
                        required
                    />
                    <div v-if="errors.password" class="invalid-feedback">{{ errors.password }}</div>
                </div>
                <div class="form-check">
                    <input id="remember" v-model="form.remember" type="checkbox" class="form-check-input" />
                    <label class="form-check-label" for="remember">Zapamti me na ovom uređaju</label>
                </div>
                <button type="submit" class="adm-btn adm-btn--primary justify-content-center" :disabled="processing">
                    {{ processing ? 'Prijavljivanje...' : 'Prijavi se' }}
                </button>
                <p class="small text-muted mb-0">
                    Nalozi se ne otvaraju javno. Ako ste zaboravili lozinku, obratite se administratoru sistema.
                </p>
            </form>
        </main>
    </div>
</template>

<script lang="ts">
import '../../../css/vendor/bootstrap-admin.scss';
import '../../../css/admin.css';
import { Head, router } from '@inertiajs/vue3';
import { defineComponent } from 'vue';

export default defineComponent({
    name: 'AdminLogin',
    components: { Head },
    data() {
        return {
            form: { email: '', password: '', remember: false },
            processing: false,
        };
    },
    computed: {
        errors(): Record<string, string> {
            return (this.$page.props.errors ?? {}) as Record<string, string>;
        },
    },
    methods: {
        submit(): void {
            router.post(this.$route('admin.login.store'), this.form, {
                onStart: () => (this.processing = true),
                onFinish: () => {
                    this.processing = false;
                    this.form.password = '';
                },
            });
        },
    },
});
</script>
