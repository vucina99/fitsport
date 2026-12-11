<?php

namespace App\Models;

use App\Content\Club;
use App\Content\Clubs;
use App\Enums\MessageStatus;
use Database\Factories\ContactMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;

/**
 * Private contact form submission. Never exposed publicly, in sitemaps or in
 * logs. Pruned after fitsport.retention.contact_months (run `model:prune`).
 */
#[Fillable(['name', 'email', 'phone', 'subject', 'message', 'location_id', 'locale', 'consent_at', 'status'])]
#[Hidden(['ip_hash'])]
class ContactMessage extends Model
{
    /** @use HasFactory<ContactMessageFactory> */
    use HasFactory, Prunable;

    protected function casts(): array
    {
        return [
            'consent_at' => 'datetime',
            'read_at' => 'datetime',
            'status' => MessageStatus::class,
        ];
    }

    /** The club the visitor picked (location_id is the club id in resources/content/clubs.php). */
    public function club(): ?Club
    {
        return app(Clubs::class)->findById($this->location_id);
    }

    /**
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        $months = (int) config('fitsport.retention.contact_months', 24);

        return static::query()->where('created_at', '<', now()->subMonths($months));
    }
}
