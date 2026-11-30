<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Service;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    protected $model = Subscription::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startedAt = fake()->dateTimeBetween('-12 months', '-1 day');

        return [
            'user_id' => User::factory(),
            'service_id' => Service::factory(),
            'started_at' => $startedAt,
            'ends_at' => fake()->optional(0.6)->dateTimeBetween($startedAt, '+12 months'),
            'status' => fake()->randomElement(['active', 'active', 'active', 'paused', 'cancelled']),
        ];
    }
}
