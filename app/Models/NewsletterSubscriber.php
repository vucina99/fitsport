<?php

namespace App\Models;

use Database\Factories\NewsletterSubscriberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Support\Str;

/**
 * Newsletter subscriber. Receives mail only after confirming the address
 * (double opt-in) and until unsubscribing. Private: never public, never logged
 * with the address. Unconfirmed and unsubscribed rows are pruned.
 */
#[Fillable(['email', 'locale', 'consent_at'])]
#[Hidden(['token', 'ip_hash'])]
class NewsletterSubscriber extends Model
{
    /** @use HasFactory<NewsletterSubscriberFactory> */
    use HasFactory, Prunable;

    /** Days an unconfirmed subscription waits for its confirmation click. */
    public const CONFIRM_DAYS = 7;

    /** Days an unsubscribed address is kept, so a late click on an old link still makes sense. */
    public const UNSUBSCRIBED_DAYS = 30;

    protected function casts(): array
    {
        return [
            'consent_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
        ];
    }

    public static function newToken(): string
    {
        return Str::random(64);
    }

    /** Confirmed and still subscribed: the only addresses that get news. */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNotNull($query->qualifyColumn('confirmed_at'))
            ->whereNull($query->qualifyColumn('unsubscribed_at'));
    }

    public function isActive(): bool
    {
        return $this->confirmed_at !== null && $this->unsubscribed_at === null;
    }

    public function status(): string
    {
        return match (true) {
            $this->unsubscribed_at !== null => 'unsubscribed',
            $this->confirmed_at !== null => 'active',
            default => 'pending',
        };
    }

    /**
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->where(fn (Builder $q) => $q
            ->where(fn (Builder $p) => $p
                ->whereNull('confirmed_at')
                ->whereNull('unsubscribed_at')
                ->where('updated_at', '<', now()->subDays(self::CONFIRM_DAYS)))
            ->orWhere('unsubscribed_at', '<', now()->subDays(self::UNSUBSCRIBED_DAYS)));
    }
}
