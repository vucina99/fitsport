<?php

namespace App\Enums;

/**
 * CMS role. There is no public registration; accounts are created by an
 * administrator (or the env-driven AdminUserSeeder for the first admin).
 *
 * - Admin: everything, including user accounts.
 * - Editor: news and the inbox.
 * - Reception: only the inbox (contact messages and complaints).
 */
enum UserRole: string
{
    case Admin = 'admin';
    case Editor = 'editor';
    case Reception = 'reception';

    /** Serbian label for the admin UI. */
    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Editor => 'Urednik',
            self::Reception => 'Recepcija',
        };
    }

    /** Short Serbian explanation shown next to the role picker. */
    public function description(): string
    {
        return match ($this) {
            self::Admin => 'Pun pristup: poruke, žalbe i sugestije, novosti i korisnici.',
            self::Editor => 'Piše novosti i radi sa porukama, žalbama i sugestijama. Nema pristup korisnicima.',
            self::Reception => 'Samo poruke, žalbe i sugestije: čita ih i obrađuje. Ne piše novosti.',
        };
    }

    public function canManageContent(): bool
    {
        return $this === self::Admin || $this === self::Editor;
    }

    public function canUseInbox(): bool
    {
        return true;
    }

    public function canManageUsers(): bool
    {
        return $this === self::Admin;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Roles that work the inbox (contact messages, complaints).
     *
     * @return list<string>
     */
    public static function inboxValues(): array
    {
        return array_values(array_map(
            fn (self $role) => $role->value,
            array_filter(self::cases(), fn (self $role) => $role->canUseInbox()),
        ));
    }

    /**
     * Options for the admin role picker.
     *
     * @return list<array{value: string, label: string, description: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $role) => [
            'value' => $role->value,
            'label' => $role->label(),
            'description' => $role->description(),
        ], self::cases());
    }
}
