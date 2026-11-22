import { execFileSync } from 'node:child_process';

/**
 * Creates (or resets) a local-only admin account used by the admin E2E flow.
 * Runs against the local database of the server under test, never production.
 */
export default function globalSetup(): void {
    if (process.env.E2E_SKIP_SETUP) {
        return;
    }

    const email = process.env.E2E_ADMIN_EMAIL ?? 'e2e-admin@fitsport.test';
    const password = process.env.E2E_ADMIN_PASSWORD ?? 'e2e-local-only-password-2026';

    const code = [
        "if (app()->environment('production')) { throw new RuntimeException('Refusing to seed an E2E admin in production.'); }",
        `$u = App\\Models\\User::query()->firstOrNew(['email' => '${email}']);`,
        "$u->name = 'E2E Admin';",
        `$u->password = '${password}';`,
        '$u->role = App\\Enums\\UserRole::Admin; $u->is_active = true; $u->save();',
    ].join(' ');

    execFileSync('php', ['artisan', 'tinker', '--execute', code], { stdio: 'ignore' });
    process.env.E2E_ADMIN_EMAIL = email;
    process.env.E2E_ADMIN_PASSWORD = password;
}
