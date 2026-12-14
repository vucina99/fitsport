<?php

namespace Database\Factories;

use App\Models\NewsletterSubscriber;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NewsletterSubscriber>
 */
class NewsletterSubscriberFactory extends Factory
{
    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'locale' => 'sr',
            'consent_at' => now(),
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (NewsletterSubscriber $subscriber) {
            $subscriber->token ??= NewsletterSubscriber::newToken();
        });
    }

    public function confirmed(): static
    {
        return $this->afterMaking(function (NewsletterSubscriber $subscriber) {
            $subscriber->confirmed_at = now();
        });
    }

    public function unsubscribed(): static
    {
        return $this->confirmed()->afterMaking(function (NewsletterSubscriber $subscriber) {
            $subscriber->unsubscribed_at = now();
        });
    }
}
