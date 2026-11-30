<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\MediaFile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MediaFile>
 */
class MediaFileFactory extends Factory
{
    protected $model = MediaFile::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $fileName = fake()->unique()->slug(2).'.'.fake()->randomElement(['jpg', 'png', 'webp']);

        return [
            'file_name' => $fileName,
            'path' => 'media/'.$fileName,
            'mime_type' => fake()->randomElement(['image/jpeg', 'image/png', 'image/webp']),
            'size' => fake()->numberBetween(50_000, 5_000_000),
            'alt_text' => fake()->optional(0.6)->words(3, true),
            'uploaded_by' => User::factory(),
        ];
    }
}
