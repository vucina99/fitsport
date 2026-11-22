<?php

namespace App\Models;

use App\Enums\SessionStatus;
use Carbon\CarbonImmutable;
use Database\Factories\ClassSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

/**
 * One concrete class occurrence. starts_at/ends_at are UTC; use
 * localStartsAt()/localEndsAt() for Europe/Belgrade display. Create and
 * reschedule through App\Services\Schedule\ClassScheduleService.
 */
#[Fillable([
    'location_id', 'training_type_id', 'trainer_id', 'series_uuid', 'starts_at', 'ends_at',
    'capacity', 'is_full', 'status', 'cancellation_reason', 'is_demo', 'note',
])]
class ClassSession extends Model
{
    /** @use HasFactory<ClassSessionFactory> */
    use HasFactory, HasTranslations;

    /** @var list<string> */
    public array $translatable = ['cancellation_reason', 'note'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'capacity' => 'integer',
            'is_full' => 'boolean',
            'status' => SessionStatus::class,
            'is_demo' => 'boolean',
        ];
    }

    /** @return BelongsTo<Location, $this> */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /** @return BelongsTo<TrainingType, $this> */
    public function trainingType(): BelongsTo
    {
        return $this->belongsTo(TrainingType::class);
    }

    /** @return BelongsTo<Trainer, $this> */
    public function trainer(): BelongsTo
    {
        return $this->belongsTo(Trainer::class);
    }

    /**
     * Demo sessions only when demo content is enabled; cancelled sessions stay
     * visible so the calendar can show the cancellation.
     */
    #[Scope]
    protected function visibleToPublic(Builder $query): void
    {
        if (! config('fitsport.show_demo_content')) {
            $query->where($query->qualifyColumn('is_demo'), false);
        }
    }

    #[Scope]
    protected function scheduled(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), SessionStatus::Scheduled->value);
    }

    #[Scope]
    protected function upcoming(Builder $query): void
    {
        $query->where($query->qualifyColumn('starts_at'), '>=', now()->utc())
            ->orderBy($query->qualifyColumn('starts_at'));
    }

    public function isCancelled(): bool
    {
        return $this->status === SessionStatus::Cancelled;
    }

    public function localStartsAt(): CarbonImmutable
    {
        return $this->starts_at->setTimezone(config('fitsport.timezone'));
    }

    public function localEndsAt(): CarbonImmutable
    {
        return $this->ends_at->setTimezone(config('fitsport.timezone'));
    }
}
