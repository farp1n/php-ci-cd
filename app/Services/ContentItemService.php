<?php

declare(strict_types=1);

namespace App\Services;

use App\Jobs\SendContentItemCreatedNotificationJob;
use App\Models\ContentItem;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ContentItemService
{
    private const WITH_RELATIONS = [
        'category:id,name,slug',
        'author:id,name',
        'mediaFiles:id,file_name,alt_text',
        'tariffs:id,name,monthly_fee',
    ];

    /**
     * Пагінований список матеріалів із фільтрами та Eager Loading.
     *
     * @param  array{type?: string, status?: string, category_id?: int|string}  $filters
     */
    public function getPaginatedList(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        return ContentItem::query()
            ->with(self::WITH_RELATIONS)
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['category_id'] ?? null, fn ($q, $id) => $q->where('category_id', $id))
            ->latest('created_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Створення матеріалу в транзакції: запис + синхронізація M:M зв'язків.
     * Після коміту диспетчеризується фонове завдання-сповіщення.
     *
     * @param  array<string, mixed>  $data  валідовані дані з FormRequest
     */
    public function createItem(array $data, User $author): ContentItem
    {
        $item = DB::transaction(function () use ($data, $author): ContentItem {
            $item = ContentItem::create([
                'title' => $data['title'],
                'type' => $data['type'],
                'body' => $data['body'],
                'category_id' => $data['category_id'],
                'slug' => $this->uniqueSlug($data['title']),
                'status' => ContentItem::STATUS_PENDING,
                'author_id' => $author->id,
            ]);

            $item->mediaFiles()->sync($data['media_files'] ?? []);
            $item->tariffs()->sync($data['tariffs'] ?? []);

            return $item;
        });

        SendContentItemCreatedNotificationJob::dispatch($item->id);

        return $item->load(self::WITH_RELATIONS);
    }

    /**
     * Оновлення матеріалу в транзакції; статус повертається на модерацію.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateItem(ContentItem $item, array $data): ContentItem
    {
        return DB::transaction(function () use ($item, $data): ContentItem {
            $item->update(collect($data)->except(['media_files', 'tariffs'])->all());
            $item->status = ContentItem::STATUS_PENDING;
            $item->save();

            if (array_key_exists('media_files', $data)) {
                $item->mediaFiles()->sync($data['media_files']);
            }
            if (array_key_exists('tariffs', $data)) {
                $item->tariffs()->sync($data['tariffs']);
            }

            return $item->load(self::WITH_RELATIONS);
        });
    }

    /**
     * Видалення матеріалу в транзакції (ревізії та pivot-зв'язки
     * видаляються каскадно на рівні БД).
     */
    public function deleteItem(ContentItem $item): void
    {
        DB::transaction(fn () => $item->delete());
    }

    /**
     * Чистий бізнес-метод: ціна тарифу зі знижкою акції.
     * Ізольований від HTTP/БД — підходить для Unit-тестування.
     */
    public function calculatePromotionPrice(float $price, float $discountPercent): float
    {
        if ($discountPercent < 0 || $discountPercent > 100) {
            throw new InvalidArgumentException('Відсоток знижки має бути в межах від 0 до 100.');
        }

        return round($price * (1 - $discountPercent / 100), 2);
    }

    private function uniqueSlug(string $title): string
    {
        $slug = Str::slug($title);
        $candidate = $slug;
        $i = 2;

        while (ContentItem::where('slug', $candidate)->exists()) {
            $candidate = $slug.'-'.$i;
            $i++;
        }

        return $candidate;
    }
}
