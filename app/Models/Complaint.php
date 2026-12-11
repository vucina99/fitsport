<?php

namespace App\Models;

use App\Content\Club;
use App\Content\Clubs;
use App\Enums\ComplaintPriority;
use App\Enums\ComplaintStatus;
use App\Enums\ComplaintType;
use Database\Factories\ComplaintFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Complaint, suggestion or praise. Private: never in sitemaps, public APIs or
 * logs. Only resolved/closed complaints are pruned after
 * fitsport.retention.complaint_months. Create through ComplaintService.
 */
#[Fillable([
    'type', 'name', 'email', 'phone', 'location_id', 'subject', 'message', 'locale',
    'status', 'priority', 'assigned_to', 'consent_at',
])]
#[Hidden(['ip_hash'])]
class Complaint extends Model
{
    /** @use HasFactory<ComplaintFactory> */
    use HasFactory, Prunable;

    protected function casts(): array
    {
        return [
            'type' => ComplaintType::class,
            'status' => ComplaintStatus::class,
            'priority' => ComplaintPriority::class,
            'resolved_at' => 'datetime',
            'consent_at' => 'datetime',
        ];
    }

    /** The club the visitor picked (location_id is the club id in resources/content/clubs.php). */
    public function club(): ?Club
    {
        return app(Clubs::class)->findById($this->location_id);
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /** @return HasMany<ComplaintNote, $this> */
    public function notes(): HasMany
    {
        return $this->hasMany(ComplaintNote::class)->orderBy('created_at')->orderBy('id');
    }

    /**
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        $cutoff = now()->subMonths((int) config('fitsport.retention.complaint_months', 36));

        return static::query()
            ->whereIn('status', [ComplaintStatus::Resolved->value, ComplaintStatus::Closed->value])
            ->where(function (Builder $q) use ($cutoff) {
                $q->where('resolved_at', '<', $cutoff)
                    ->orWhere(fn (Builder $n) => $n->whereNull('resolved_at')->where('updated_at', '<', $cutoff));
            });
    }
}
