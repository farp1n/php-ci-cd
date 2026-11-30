<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ContentItem;
use App\Models\MediaFile;
use App\Models\Role;
use App\Models\Tariff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ContentItemDatabaseTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $slug, string $name): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => $name]);

        return User::factory()->create(['role_id' => $role->id]);
    }

    /**
     * Перевіряє вибірку матеріалів із підвантаженими зв'язками (Eager Loading).
     */
    public function test_can_fetch_content_items_with_relations(): void
    {
        $category = Category::factory()->create(['name' => 'Акції']);
        $item = ContentItem::factory()->create([
            'category_id' => $category->id,
            'title' => 'Знижка -50% на роумінг',
            'status' => ContentItem::STATUS_PUBLISHED,
        ]);
        $item->mediaFiles()->attach(MediaFile::factory()->create()->id);

        $response = $this->getJson('/api/v1/content-items');

        $response->assertStatus(200)
            ->assertJsonFragment(['title' => 'Знижка -50% на роумінг'])
            ->assertJsonFragment(['name' => 'Акції']);
    }

    /**
     * Перевіряє створення матеріалу з прив'язкою до категорії (1:M)
     * та синхронізацію зв'язків M:M (медіафайли, тарифи) у БД.
     */
    public function test_can_create_content_item_with_category_and_pivots_in_database(): void
    {
        $editor = $this->userWithRole('editor', 'Контент-менеджер');
        $category = Category::factory()->create();
        $media = MediaFile::factory()->count(2)->create();
        $tariffs = Tariff::factory()->count(2)->create();

        $payload = [
            'title' => 'Весняна акція на інтернет-пакети',
            'type' => 'promotion',
            'body' => 'Подвійний обсяг інтернету для нових абонентів до кінця місяця.',
            'category_id' => $category->id,
            'media_files' => $media->pluck('id')->toArray(),
            'tariffs' => $tariffs->pluck('id')->toArray(),
        ];

        Sanctum::actingAs($editor);

        $response = $this->postJson('/api/v1/content-items', $payload);

        $response->assertStatus(201);

        // Запис у таблиці content_items
        $this->assertDatabaseHas('content_items', [
            'title' => 'Весняна акція на інтернет-пакети',
            'type' => 'promotion',
            'status' => 'pending',
            'category_id' => $category->id,
            'author_id' => $editor->id,
        ]);

        $itemId = $response->json('data.id');

        // Pivot-таблиця content_item_media
        foreach ($media as $file) {
            $this->assertDatabaseHas('content_item_media', [
                'content_item_id' => $itemId,
                'media_file_id' => $file->id,
            ]);
        }

        // Pivot-таблиця content_item_tariff
        foreach ($tariffs as $tariff) {
            $this->assertDatabaseHas('content_item_tariff', [
                'content_item_id' => $itemId,
                'tariff_id' => $tariff->id,
            ]);
        }
    }

    /**
     * Перевіряє каскадне видалення ревізій разом із матеріалом.
     */
    public function test_destroy_removes_content_item_and_its_revisions(): void
    {
        $admin = $this->userWithRole('administrator', 'Адміністратор');
        $item = ContentItem::factory()->create();
        $item->revisions()->create([
            'editor_id' => null,
            'body' => 'Початкова версія тексту матеріалу.',
        ]);

        Sanctum::actingAs($admin);

        $this->deleteJson('/api/v1/content-items/'.$item->id)->assertStatus(200);

        $this->assertDatabaseMissing('content_items', ['id' => $item->id]);
        $this->assertDatabaseMissing('revisions', ['content_item_id' => $item->id]);
    }
}
