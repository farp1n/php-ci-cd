<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\SendContentItemCreatedNotificationJob;
use App\Models\Category;
use App\Models\ContentItem;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Feature-тести рефакторингу лаби 9: однаковий стан БД через
 * веб-форму та API v1, фонове завдання через чергу.
 */
class ContentItemRefactoringTest extends TestCase
{
    use RefreshDatabase;

    private function editor(): User
    {
        $role = Role::firstOrCreate(['slug' => 'editor'], ['name' => 'Контент-менеджер']);

        return User::factory()->create(['role_id' => $role->id]);
    }

    private function payload(Category $category): array
    {
        return [
            'title' => 'Рефакторингова акція',
            'type' => 'promotion',
            'body' => 'Перевірка ідентичності стану після рефакторингу на сервісний шар.',
            'category_id' => $category->id,
        ];
    }

    /**
     * Web і API створюють матеріал у однаковому стані:
     * pending, author_id, slug, однакові поля.
     */
    public function test_web_and_api_produce_identical_item_state(): void
    {
        Queue::fake();

        $category = Category::factory()->create();
        $editor = $this->editor();

        // Шлях 1: веб-форма
        $this->actingAs($editor)->post('/content-items', $this->payload($category))
            ->assertRedirect();
        $webItem = ContentItem::latest('id')->first();

        // Шлях 2: API v1 з тим самим редактором
        Sanctum::actingAs($editor);
        $this->postJson('/api/v1/content-items', $this->payload($category))
            ->assertCreated();
        $apiItem = ContentItem::latest('id')->first();

        // Ідентичний бізнес-стан (slug відрізняється суфіксом унікальності)
        $this->assertSame($webItem->title, $apiItem->title);
        $this->assertSame($webItem->type, $apiItem->type);
        $this->assertSame($webItem->status, $apiItem->status);
        $this->assertSame($webItem->author_id, $apiItem->author_id);
        $this->assertSame($webItem->category_id, $apiItem->category_id);
        $this->assertSame('pending', $apiItem->status);
    }

    /**
     * Створення матеріалу через API ставить фонове завдання
     * у чергу ПІСЛЯ транзакції (Queue::fake).
     */
    public function test_store_dispatches_notification_job_to_queue(): void
    {
        Queue::fake();

        $category = Category::factory()->create();
        $editor = $this->editor();

        Sanctum::actingAs($editor);
        $this->postJson('/api/v1/content-items', $this->payload($category))
            ->assertCreated();

        Queue::assertPushed(
            SendContentItemCreatedNotificationJob::class,
            fn (SendContentItemCreatedNotificationJob $job) => $job->contentItemId === ContentItem::latest('id')->first()->id
        );
    }

    /**
     * Видалення через API каскадно прибирає ревізії та pivot-зв'язки.
     */
    public function test_delete_via_api_removes_item_and_relations(): void
    {
        $adminRole = Role::firstOrCreate(['slug' => 'administrator'], ['name' => 'Адміністратор']);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);
        $item = ContentItem::factory()->create();
        $item->revisions()->create([
            'editor_id' => $admin->id,
            'body' => 'Перша ревізія матеріалу',
        ]);

        Sanctum::actingAs($admin);
        $this->deleteJson('/api/v1/content-items/'.$item->id)->assertOk();

        $this->assertDatabaseMissing('content_items', ['id' => $item->id]);
        $this->assertDatabaseMissing('revisions', ['content_item_id' => $item->id]);
    }

    /**
     * apiResource повертає 405/відсутній маршрут для методів,
     * не оголошених у apiResource (наприклад, web-only дії відсутні).
     */
    public function test_api_only_exposes_resource_methods(): void
    {
        // apiResource не реєструє create/edit — це підтверджуємо,
        // що API-сurface мінімальний і передбачуваний.
        $this->getJson('/api/v1/content-items/1/edit')->assertStatus(404);
        $this->getJson('/api/v1/content-items/create')->assertStatus(404);
    }
}
