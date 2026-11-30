<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentItemAccessTest extends TestCase
{
    use RefreshDatabase;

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
     * Негативний сценарій: запит без заголовка X-User-Role
     * переривається middleware зі статусом 403 Forbidden.
     */
    public function test_store_without_role_header_is_blocked_by_middleware(): void
    {
        $response = $this->postJson('/content-items', $this->validPayload());

        $response->assertStatus(403)
            ->assertJson([
                'status' => 'access_denied',
            ]);
    }

    /**
     * Негативний сценарій: абонент (роль subscriber) не може
     * створювати контент-матеріали.
     */
    public function test_store_with_subscriber_role_is_blocked(): void
    {
        $response = $this->withHeaders([
            'X-User-Role' => 'subscriber',
        ])->postJson('/content-items', $this->validPayload());

        $response->assertStatus(403)
            ->assertJson([
                'status' => 'access_denied',
            ]);
    }

    /**
     * Позитивний сценарій: редактор створює матеріал (201 Created),
     * відповідь збагачується службовим заголовком пост-обробки.
     */
    public function test_store_with_editor_role_passes_and_sets_moderation_header(): void
    {
        $response = $this->withHeaders([
            'X-User-Role' => 'editor',
        ])->postJson('/content-items', $this->validPayload());

        $response->assertStatus(201)
            ->assertJsonPath('status', 'created')
            ->assertJsonPath('data.status', 'pending')
            ->assertHeader('X-Moderation-Status', 'pending');
    }

    /**
     * Адміністратор також має право створювати контент.
     */
    public function test_store_with_administrator_role_is_allowed(): void
    {
        $response = $this->withHeaders([
            'X-User-Role' => 'administrator',
        ])->postJson('/content-items', $this->validPayload());

        $response->assertStatus(201);
    }

    /**
     * Публічний перегляд не потребує ролі редактора.
     */
    public function test_public_index_is_accessible_without_role(): void
    {
        $response = $this->getJson('/content-items');

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success');
    }
}
