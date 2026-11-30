<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ContentItem;
use App\Models\Revision;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Revision>
 */
class RevisionFactory extends Factory
{
    protected $model = Revision::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'content_item_id' => ContentItem::factory(),
            'editor_id' => User::factory(),
            'body' => fake()->paragraphs(2, true),
            'note' => fake()->optional(0.5)->sentence(),
        ];
    }
}
