<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    protected $model = Service::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'code' => strtoupper(Str::slug($name, '_')).'_'.fake()->unique()->numberBetween(10, 99),
            'name' => ucfirst($name),
            'description' => fake()->sentence(),
            'price' => fake()->randomFloat(2, 10, 300),
            'is_active' => true,
        ];
    }
}
