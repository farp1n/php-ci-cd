<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Category;
use App\Models\ContentItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ContentItem>
 */
class ContentItemFactory extends Factory
{
    protected $model = ContentItem::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->sentence(4);
        $type = fake()->randomElement([ContentItem::TYPE_NEWS, ContentItem::TYPE_PROMOTION]);

        return [
            'type' => $type,
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(1, 9999),
            'body' => fake()->paragraphs(3, true),
            'status' => fake()->randomElement([
                ContentItem::STATUS_PUBLISHED,
                ContentItem::STATUS_PUBLISHED,
                ContentItem::STATUS_PUBLISHED,
                ContentItem::STATUS_PENDING,
                ContentItem::STATUS_DRAFT,
            ]),
            'category_id' => Category::factory(),
            'author_id' => User::factory(),
            'published_at' => fake()->optional(0.7)->dateTimeBetween('-6 months', 'now'),
            'views_count' => fake()->numberBetween(0, 5000),
        ];
    }
}
