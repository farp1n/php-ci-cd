<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ContentItem;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentItemViewTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $slug, string $name): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => $name]);

        return User::factory()->create(['role_id' => $role->id]);
    }

    /**
     * Сторінка списку відображає матеріали з БД (Eager Loading у таблиці).
     */
    public function test_index_page_displays_content_items(): void
    {
        $category = Category::factory()->create(['name' => 'Акції']);
        ContentItem::factory()->create([
            'title' => 'Унікальна літня акція на інтернет',
            'category_id' => $category->id,
        ]);

        $response = $this->get('/content-items');

        $response->assertStatus(200)
            ->assertSee('Унікальна літня акція на інтернет')
            ->assertSee('Акції');
    }

    /**
     * Гість не бачить кнопку створення та не має доступу до форми.
     */
    public function test_guest_is_redirected_to_login_on_create_page(): void
    {
        $this->get('/content-items/create')->assertRedirect('/login');

        $this->get('/content-items')->assertDontSee('Додати новий матеріал');
    }

    /**
     * Абонент бачить список, але не бачить кнопок керування
     * для чужих матеріалів (@can у шаблоні).
     */
    public function test_subscriber_sees_read_only_index(): void
    {
        $subscriber = $this->userWithRole('subscriber', 'Абонент');
        $item = ContentItem::factory()->create();

        $response = $this->actingAs($subscriber)->get('/content-items');

        $response->assertStatus(200)
            ->assertSee($item->title)
            ->assertDontSee('Редаг.')
            ->assertDontSee('Додати новий матеріал');
    }

    /**
     * Редактор бачить кнопки редагування/видалення для власного
     * матеріалу, але не для чужого.
     */
    public function test_editor_sees_buttons_only_for_own_items(): void
    {
        $editor = $this->userWithRole('editor', 'Контент-менеджер');
        $own = ContentItem::factory()->create(['author_id' => $editor->id, 'title' => 'Мій матеріал']);
        $foreign = ContentItem::factory()->create(['title' => 'Чужий матеріал']);

        $response = $this->actingAs($editor)->get('/content-items');

        $response->assertStatus(200)
            ->assertSee('Додати новий матеріал')
            ->assertSee('Мій матеріал');

        // Кнопки присутні в таблиці, але лише біля власного запису —
        // перевіряємо через скомпільований HTML: форма видалення веде на власний id.
        $response->assertSee(route('content-items.edit', $own), false);
        $response->assertDontSee(route('content-items.edit', $foreign), false);
    }

    /**
     * Форма створення рендериться для редактора з компонентами та CSRF-токеном.
     */
    public function test_create_form_is_displayed_for_editor(): void
    {
        $editor = $this->userWithRole('editor', 'Контент-менеджер');

        $response = $this->actingAs($editor)->get('/content-items/create');

        $response->assertStatus(200)
            ->assertSee('Створення контент-матеріалу')
            ->assertSee('name="_token"', false)
            ->assertSee('name="title"', false)
            ->assertSee('name="category_id"', false);
    }

    /**
     * Невалідні дані форми → редірект назад із помилками валідації.
     */
    public function test_store_validates_input_and_returns_errors(): void
    {
        $editor = $this->userWithRole('editor', 'Контент-менеджер');

        $response = $this->actingAs($editor)->post('/content-items', [
            'title' => '',
            'type' => 'invalid-type',
            'body' => 'коротко',
        ]);

        $response->assertSessionHasErrors(['title', 'type', 'body', 'category_id']);
    }

    /**
     * Успішне створення через веб-форму → редірект на список
     * із flash-повідомленням, записом у БД та author_id = поточний користувач.
     */
    public function test_store_via_web_form_redirects_with_success(): void
    {
        $editor = $this->userWithRole('editor', 'Контент-менеджер');
        $category = Category::factory()->create();

        $response = $this->actingAs($editor)->post('/content-items', [
            'title' => 'Осіння акція на роумінг',
            'type' => 'promotion',
            'body' => 'Знижка 25% на всі пакети роумінгу до кінця листопада.',
            'category_id' => $category->id,
        ]);

        $response->assertRedirect(route('content-items.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('content_items', [
            'title' => 'Осіння акція на роумінг',
            'status' => 'pending',
            'author_id' => $editor->id,
        ]);
    }

    /**
     * Абонент не може створювати матеріали — ContentItemPolicy повертає 403.
     */
    public function test_store_as_subscriber_is_denied(): void
    {
        $subscriber = $this->userWithRole('subscriber', 'Абонент');

        $response = $this->actingAs($subscriber)->post('/content-items', [
            'title' => 'Тестовий матеріал',
            'type' => 'news',
            'body' => 'Достатньо довгий текст для проходження валідації.',
            'category_id' => Category::factory()->create()->id,
        ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('content_items', ['title' => 'Тестовий матеріал']);
    }

    /**
     * Авторизований користувач без прав не може відкрити форму
     * редагування чужого матеріалу (403 Forbidden).
     */
    public function test_non_author_cannot_open_edit_form_of_foreign_item(): void
    {
        $editor = $this->userWithRole('editor', 'Контент-менеджер');
        $item = ContentItem::factory()->create(); // author_id = null

        $this->actingAs($editor)
            ->get('/content-items/'.$item->id.'/edit')
            ->assertForbidden();
    }

    /**
     * Сторінка перегляду матеріалу показує деталі та зв'язки.
     */
    public function test_show_page_displays_item_details(): void
    {
        $item = ContentItem::factory()->create(['title' => 'Детальна новина']);

        $response = $this->get('/content-items/'.$item->id);

        $response->assertStatus(200)
            ->assertSee('Детальна новина')
            ->assertSee('Історія ревізій');
    }

    /**
     * Форма редагування містить поточні значення та @method('PUT').
     */
    public function test_edit_form_is_prefilled(): void
    {
        $editor = $this->userWithRole('editor', 'Контент-менеджер');
        $item = ContentItem::factory()->create([
            'title' => 'Редагована новина',
            'author_id' => $editor->id,
        ]);

        $response = $this->actingAs($editor)->get('/content-items/'.$item->id.'/edit');

        $response->assertStatus(200)
            ->assertSee('Редагована новина')
            ->assertSee('name="_method"', false)
            ->assertSee('value="PUT"', false);
    }
}
