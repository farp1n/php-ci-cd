<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ContentItem;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ContentItemApiSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $slug, string $name): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => $name]);

        return User::factory()->create(['role_id' => $role->id]);
    }

    private function validPayload(): array
    {
        return [
            'title' => 'Акція: безлімітний роумінг на вихідні',
            'type' => 'promotion',
            'body' => 'Підключіть пакет «Роумінг Європа» зі знижкою 30% до 30.11.2026.',
            'category_id' => Category::factory()->create()->id,
        ];
    }

    /**
     * 401 Unauthorized: запит на створення без Bearer-токена.
     */
    public function test_unauthenticated_user_cannot_create_content_item(): void
    {
        $response = $this->postJson('/api/v1/content-items', $this->validPayload());

        $response->assertStatus(401);
    }

    /**
     * 403 Forbidden: абонент має валідний токен, але не має прав
     * на створення контенту (ContentItemPolicy::create).
     */
    public function test_subscriber_cannot_create_content_item(): void
    {
        $subscriber = $this->userWithRole('subscriber', 'Абонент');

        Sanctum::actingAs($subscriber);

        $response = $this->postJson('/api/v1/content-items', $this->validPayload());

        $response->assertStatus(403);
    }

    /**
     * 201 Created: редактор створює матеріал, author_id прив'язується
     * до автентифікованого користувача.
     */
    public function test_editor_can_create_content_item(): void
    {
        $editor = $this->userWithRole('editor', 'Контент-менеджер');

        Sanctum::actingAs($editor);

        $response = $this->postJson('/api/v1/content-items', $this->validPayload());

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => ['id', 'title', 'type', 'body', 'status', 'author_id', 'category_id'],
            ])
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.author_id', $editor->id);

        $this->assertDatabaseHas('content_items', [
            'author_id' => $editor->id,
            'status' => 'pending',
        ]);
    }

    /**
     * Автор може редагувати власний матеріал.
     */
    public function test_author_can_update_own_content_item(): void
    {
        $editor = $this->userWithRole('editor', 'Контент-менеджер');
        $item = ContentItem::factory()->create(['author_id' => $editor->id]);

        Sanctum::actingAs($editor);

        $response = $this->putJson('/api/v1/content-items/'.$item->id, [
            'title' => 'Оновлена назва матеріалу',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.title', 'Оновлена назва матеріалу');
    }

    /**
     * 403 Forbidden: інший редактор не може редагувати чужий матеріал.
     */
    public function test_editor_cannot_update_another_users_content_item(): void
    {
        $owner = $this->userWithRole('editor', 'Контент-менеджер');
        $intruder = $this->userWithRole('editor', 'Інший редактор');
        $item = ContentItem::factory()->create(['author_id' => $owner->id]);

        Sanctum::actingAs($intruder);

        $response = $this->putJson('/api/v1/content-items/'.$item->id, [
            'title' => 'Спроба перезапису чужого матеріалу',
        ]);

        $response->assertStatus(403);
    }

    /**
     * 403 Forbidden: не-автор не може видалити чужий матеріал.
     */
    public function test_editor_cannot_delete_another_users_content_item(): void
    {
        $owner = $this->userWithRole('editor', 'Контент-менеджер');
        $intruder = $this->userWithRole('editor', 'Інший редактор');
        $item = ContentItem::factory()->create(['author_id' => $owner->id]);

        Sanctum::actingAs($intruder);

        $response = $this->deleteJson('/api/v1/content-items/'.$item->id);

        $response->assertStatus(403);
        $this->assertDatabaseHas('content_items', ['id' => $item->id]);
    }

    /**
     * Адміністратор може видаляти будь-який матеріал.
     */
    public function test_administrator_can_delete_any_content_item(): void
    {
        $admin = $this->userWithRole('administrator', 'Адміністратор');
        $item = ContentItem::factory()->create();

        Sanctum::actingAs($admin);

        $response = $this->deleteJson('/api/v1/content-items/'.$item->id);

        $response->assertStatus(200);
        $this->assertDatabaseMissing('content_items', ['id' => $item->id]);
    }

    /**
     * Публічне читання API не потребує токена.
     */
    public function test_public_read_endpoints_are_accessible(): void
    {
        $this->getJson('/api/v1/content-items')->assertStatus(200);
        $this->getJson('/api/v1/tariffs')->assertStatus(200);
        $this->getJson('/api/v1/services')->assertStatus(200);
        $this->getJson('/api/v1/categories')->assertStatus(200);
    }
}
