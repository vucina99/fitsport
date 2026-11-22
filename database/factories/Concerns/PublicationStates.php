<?php

namespace Database\Factories\Concerns;

use App\Enums\TranslationStatus;

/**
 * demo()/published()/draft()/approved() states shared by content factories.
 * Factories only; models do not use this.
 */
trait PublicationStates
{
    public function published(): static
    {
        return $this->state(fn () => ['status' => 'published']);
    }

    public function draft(): static
    {
        return $this->state(fn () => ['status' => 'draft']);
    }

    public function demo(): static
    {
        return $this->state(fn () => ['is_demo' => true]);
    }

    public function approved(): static
    {
        return $this->state(fn () => ['translation_status' => TranslationStatus::Approved]);
    }
}
