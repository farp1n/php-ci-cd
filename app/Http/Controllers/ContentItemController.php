<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContentItemController extends Controller
{
    /**
     * Тимчасове in-memory сховище контент-матеріалів CMS.
     * У ЛР №6 буде замінено на моделі Eloquent ORM та таблиці БД.
     */
    private array $items = [
        [
            'id' => 1,
            'type' => 'news',
            'title' => 'Запуск 4G у Києві',
            'body' => 'Мобільний оператор повідомляє про старт комерційної експлуатації мережі 4G у Києві.',
            'category' => 'network',
            'status' => 'published',
            'author' => 'Олена Коваль',
            'created_at' => '2026-10-01 09:00:00',
        ],
        [
            'id' => 2,
            'type' => 'promotion',
            'title' => 'Акція: -30% на пакет «Роумінг Європа»',
            'body' => 'Знижка 30% на перший місяць підключення пакета роумінгу до 30.11.2026.',
            'category' => 'promotions',
            'status' => 'pending',
            'author' => 'Ігор Савченко',
            'created_at' => '2026-11-10 14:30:00',
        ],
        [
            'id' => 3,
            'type' => 'news',
            'title' => 'Нові тарифні плани з безлімітним 5G',
            'body' => 'Оновлено лінійку тарифів: додано безлімітний інтернет на швидкості до 1 Гбіт/с.',
            'category' => 'tariffs',
            'status' => 'published',
            'author' => 'Олена Коваль',
            'created_at' => '2026-09-15 11:00:00',
        ],
    ];

    /**
     * Display a listing of the content items.
     */
    public function index(Request $request): JsonResponse
    {
        $items = $this->items;

        if ($type = $request->query('type')) {
            $items = array_values(array_filter(
                $items,
                fn (array $item): bool => $item['type'] === $type,
            ));
        }

        return response()->json([
            'status' => 'success',
            'data' => $items,
        ], 200);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): JsonResponse
    {
        return response()->json([
            'status' => 'info',
            'message' => 'Форми керування контентом будуть реалізовані у ЛР №7 (Blade).',
        ], 200);
    }

    /**
     * Store a newly created content item in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:255'],
            'type' => ['required', 'string', 'in:news,promotion'],
            'body' => ['required', 'string', 'min:10'],
            'category' => ['required', 'string', 'max:100'],
        ]);

        $newItem = [
            'id' => count($this->items) + 1,
            'type' => $validated['type'],
            'title' => $validated['title'],
            'body' => $validated['body'],
            'category' => $validated['category'],
            'status' => 'pending',
            'author' => $request->header('X-Author-Name', 'unknown'),
            'created_at' => now()->format('Y-m-d H:i:s'),
        ];

        $this->items[] = $newItem;

        return response()->json([
            'status' => 'created',
            'data' => $newItem,
        ], 201);
    }

    /**
     * Display the specified content item.
     */
    public function show(string $id): JsonResponse
    {
        $item = $this->findItem((int) $id);

        if ($item === null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Контент-матеріал із зазначеним ідентифікатором не знайдено.',
            ], 404);
        }

        return response()->json(['status' => 'success', 'data' => $item], 200);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id): JsonResponse
    {
        return response()->json([
            'status' => 'info',
            'message' => 'Форми редагування будуть реалізовані у ЛР №7 (Blade).',
        ], 200);
    }

    /**
     * Update the specified content item in storage.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $index = $this->findIndex((int) $id);

        if ($index === null) {
            return $this->notFound();
        }

        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'min:3', 'max:255'],
            'type' => ['sometimes', 'string', 'in:news,promotion'],
            'body' => ['sometimes', 'string', 'min:10'],
            'category' => ['sometimes', 'string', 'max:100'],
        ]);

        $this->items[$index] = array_merge($this->items[$index], $validated);
        $this->items[$index]['status'] = 'pending';

        return response()->json([
            'status' => 'success',
            'data' => $this->items[$index],
        ], 200);
    }

    /**
     * Remove the specified content item from storage.
     */
    public function destroy(string $id): JsonResponse
    {
        $index = $this->findIndex((int) $id);

        if ($index === null) {
            return $this->notFound();
        }

        $removed = $this->items[$index];
        unset($this->items[$index]);
        $this->items = array_values($this->items);

        return response()->json([
            'status' => 'deleted',
            'data' => $removed,
        ], 200);
    }

    private function findItem(int $id): ?array
    {
        $index = $this->findIndex($id);

        return $index === null ? null : $this->items[$index];
    }

    private function findIndex(int $id): ?int
    {
        foreach ($this->items as $index => $item) {
            if ($item['id'] === $id) {
                return $index;
            }
        }

        return null;
    }

    private function notFound(): JsonResponse
    {
        return response()->json([
            'status' => 'error',
            'message' => 'Контент-матеріал із зазначеним ідентифікатором не знайдено.',
        ], 404);
    }
}
