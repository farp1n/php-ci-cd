<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Tariff;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tariff>
 */
class TariffFactory extends Factory
{
    protected $model = Tariff::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $names = ['Базовий', 'Стандарт', 'Преміум', 'Бізнес', 'Сімейний'];
        $name = fake()->unique()->randomElement($names).'-'.fake()->unique()->numberBetween(1, 999);

        return [
            'name' => $name,
            'monthly_fee' => fake()->randomFloat(2, 99, 999),
            'data_limit_gb' => fake()->optional(0.8)->numberBetween(5, 200),
            'minutes' => fake()->optional(0.8)->numberBetween(100, 3000),
            'sms' => fake()->optional(0.8)->numberBetween(50, 1000),
            'is_archived' => false,
        ];
    }
}
