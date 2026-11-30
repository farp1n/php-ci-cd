<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\ContentItem;
use App\Models\MediaFile;
use App\Models\Role;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\Tariff;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Ролі користувачів системи
        $roleSubscriber = Role::create(['name' => 'Абонент', 'slug' => 'subscriber']);
        $roleEditor = Role::create(['name' => 'Контент-менеджер', 'slug' => 'editor']);
        $roleAdmin = Role::create([
            'name' => 'Адміністратор',
            'slug' => 'administrator',
            'permissions' => ['content.*', 'users.*', 'reports.*'],
        ]);

        // 2. Користувачі: адміністратор, редактори, абоненти
        $admin = User::factory()->create([
            'name' => 'Адміністратор Системи',
            'email' => 'admin@operator.ua',
            'role_id' => $roleAdmin->id,
        ]);
        $editors = User::factory()->count(3)->create(['role_id' => $roleEditor->id]);
        $subscribers = User::factory()->count(10)->create(['role_id' => $roleSubscriber->id]);

        // 3. Категорії контенту (з ієрархією)
        $catNews = Category::create(['name' => 'Новини', 'slug' => 'news', 'sort_order' => 1]);
        $catPromo = Category::create(['name' => 'Акції', 'slug' => 'promotions', 'sort_order' => 2]);
        $catTariffs = Category::create(['name' => 'Тарифи', 'slug' => 'tariffs', 'sort_order' => 3]);
        $catRoaming = Category::create(['name' => 'Роумінг', 'slug' => 'roaming', 'parent_id' => $catTariffs->id, 'sort_order' => 1]);
        $catInternet = Category::create(['name' => 'Інтернет-пакети', 'slug' => 'internet', 'parent_id' => $catTariffs->id, 'sort_order' => 2]);

        // 4. Тарифні плани
        $tariffs = collect([
            Tariff::create(['name' => 'Базовий', 'monthly_fee' => 150.00, 'data_limit_gb' => 20, 'minutes' => 300, 'sms' => 100]),
            Tariff::create(['name' => 'Стандарт', 'monthly_fee' => 250.00, 'data_limit_gb' => 50, 'minutes' => 1000, 'sms' => 500]),
            Tariff::create(['name' => 'Преміум', 'monthly_fee' => 400.00, 'data_limit_gb' => null, 'minutes' => null, 'sms' => null]),
        ]);

        // 5. Додаткові послуги + сумісність із тарифами (M:M)
        $services = collect([
            Service::create(['code' => 'ROAMING_EU', 'name' => 'Роумінг Європа', 'description' => 'Безлімітні дзвінки та інтернет у Європі', 'price' => 80.00]),
            Service::create(['code' => 'SOCIAL_INF', 'name' => 'Безлімітні соцмережі', 'description' => 'Instagram, TikTok, Telegram без обмежень', 'price' => 50.00]),
            Service::create(['code' => 'VIDEO_PACK', 'name' => 'Відео-пакет', 'description' => 'Додаткові 20 ГБ для стримінгу', 'price' => 60.00]),
        ]);

        $services[0]->tariffs()->sync($tariffs->pluck('id'));
        $services[1]->tariffs()->sync([$tariffs[0]->id, $tariffs[1]->id]);
        $services[2]->tariffs()->sync([$tariffs[1]->id, $tariffs[2]->id]);

        // 6. Медіафайли медіабібліотеки
        $mediaFiles = MediaFile::factory()->count(6)->create(['uploaded_by' => $editors->first()->id]);

        // 7. Контент-матеріали з ревізіями, медіа та прив'язкою акцій до тарифів
        $newsTitles = [
            'Запуск 4G у Києві',
            'Нові тарифні плани з безлімітним 5G',
            'Покращення покриття у західних областях',
        ];
        foreach ($newsTitles as $i => $title) {
            $item = ContentItem::create([
                'type' => ContentItem::TYPE_NEWS,
                'title' => $title,
                'slug' => Str::slug($title).'-'.($i + 1),
                'body' => fake()->paragraphs(4, true),
                'status' => ContentItem::STATUS_PUBLISHED,
                'category_id' => $catNews->id,
                'author_id' => $editors[$i % $editors->count()]->id,
                'published_at' => now()->subDays($i * 7),
                'views_count' => fake()->numberBetween(100, 5000),
            ]);
            $item->revisions()->create([
                'editor_id' => $item->author_id,
                'body' => $item->body,
                'note' => 'Перша публікація',
            ]);
            $item->mediaFiles()->sync([$mediaFiles[$i % 6]->id]);
        }

        $promotions = [
            ['Акція: -30% на пакет «Роумінг Європа»', $catRoaming, [$tariffs[0]->id, $tariffs[1]->id]],
            ['Подвійний інтернет на місяць', $catInternet, [$tariffs[1]->id, $tariffs[2]->id]],
            ['Акція для нових абонентів: місяць Standard за 99 грн', $catPromo, $tariffs->pluck('id')->all()],
        ];
        foreach ($promotions as $i => [$title, $category, $tariffIds]) {
            $item = ContentItem::create([
                'type' => ContentItem::TYPE_PROMOTION,
                'title' => $title,
                'slug' => Str::slug($title).'-'.($i + 1),
                'body' => fake()->paragraphs(3, true),
                'status' => $i === 2 ? ContentItem::STATUS_PENDING : ContentItem::STATUS_PUBLISHED,
                'category_id' => $category->id,
                'author_id' => $editors[$i % $editors->count()]->id,
                'published_at' => $i === 2 ? null : now()->subDays($i * 5),
                'views_count' => fake()->numberBetween(50, 2000),
            ]);
            $item->revisions()->create([
                'editor_id' => $item->author_id,
                'body' => $item->body,
                'note' => 'Надіслано на модерацію',
            ]);
            $item->mediaFiles()->sync([$mediaFiles[($i + 3) % 6]->id]);
            $item->tariffs()->sync($tariffIds);
        }

        // 8. Підписки абонентів на послуги
        Subscription::factory()->count(15)->create([
            'user_id' => fn () => $subscribers->random()->id,
            'service_id' => fn () => $services->random()->id,
        ]);
    }
}
