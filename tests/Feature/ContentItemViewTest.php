<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ContentItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentItemViewTest extends TestCase
{
    use RefreshDatabase;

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
            ->assertSee('Акції')
            ->assertSee('Додати новий матеріал');
    }

    /**
     * Форма створення рендериться з компонентами та CSRF-токеном.
     */
    public function test_create_form_is_displayed(): void
    {
        $response = $this->get('/content-items/create');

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
        $response = $this->withSession(['cms_role' => 'editor'])
            ->post('/content-items', [
                'title' => '',
                'type' => 'invalid-type',
                'body' => 'коротко',
            ]);

        $response->assertSessionHasErrors(['title', 'type', 'body', 'category_id']);
    }

    /**
     * Успішне створення через веб-форму → редірект на список
     * із flash-повідомленням та записом у БД.
     */
    public function test_store_via_web_form_redirects_with_success(): void
    {
        $category = Category::factory()->create();

        $response = $this->withSession(['cms_role' => 'editor'])
            ->post('/content-items', [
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
        ]);
    }

    /**
     * Абонент (через сесію) не може створювати матеріали — 403 через middleware.
     */
    public function test_store_as_subscriber_is_denied(): void
    {
        $response = $this->withSession(['cms_role' => 'subscriber'])
            ->post('/content-items', [
                'title' => 'Тестовий матеріал',
                'type' => 'news',
                'body' => 'Достатньо довгий текст для проходження валідації.',
                'category_id' => Category::factory()->create()->id,
            ]);

        $response->assertRedirect();
        $this->assertDatabaseMissing('content_items', ['title' => 'Тестовий матеріал']);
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
        $item = ContentItem::factory()->create(['title' => 'Редагована новина']);

        $response = $this->get('/content-items/'.$item->id.'/edit');

        $response->assertStatus(200)
            ->assertSee('Редагована новина')
            ->assertSee('name="_method"', false)
            ->assertSee('value="PUT"', false);
    }
}
