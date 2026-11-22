<?php

namespace Database\Factories;

use App\Enums\ComplaintPriority;
use App\Enums\ComplaintStatus;
use App\Enums\ComplaintType;
use App\Models\Complaint;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Complaint>
 */
class ComplaintFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reference' => 'FS-'.now()->format('ym').'-'.Str::upper(Str::random(4)),
            'type' => ComplaintType::Complaint,
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'subject' => 'Tema',
            'message' => 'Test žalba.',
            'locale' => 'sr',
            'status' => ComplaintStatus::New,
            'priority' => ComplaintPriority::Normal,
            'consent_at' => now(),
        ];
    }

    public function resolved(): static
    {
        return $this->state(fn () => ['status' => ComplaintStatus::Resolved, 'resolved_at' => now()]);
    }
}
