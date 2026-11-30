<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ContentItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ContentItemController extends Controller
{
    /**
     * Зв'язки, що підвантажуються для списку та картки матеріалу.
     * Eager Loading уникає проблеми N+1 запитів.
     */
    private const WITH_RELATIONS = [
        'category:id,name,slug',
        'author:id,name',
        'mediaFiles:id,file_name,alt_text',
        'tariffs:id,name,monthly_fee',
    ];

    /**
     * Display a listing of the content items (з пагінацією та фільтрами).
     */
    public function index(Request $request): JsonResponse
    {
        $items = ContentItem::query()
            ->with(self::WITH_RELATIONS)
            ->when($request->query('type'), fn ($q, $type) => $q->where('type', $type))
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->when($request->query('category_id'), fn ($q, $id) => $q->where('category_id', $id))
            ->latest('created_at')
            ->paginate(15);

        return response()->json([
            'status' => 'success',
            'data' => $items,
        ], 200);
    }

    /**
     * Store a newly created content item (статус pending — на модерацію).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:255'],
            'type' => ['required', 'string', 'in:news,promotion'],
            'body' => ['required', 'string', 'min:10'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'media_files' => ['nullable', 'array'],
            'media_files.*' => ['integer', 'exists:media_files,id'],
            'tariffs' => ['nullable', 'array'],
            'tariffs.*' => ['integer', 'exists:tariffs,id'],
        ]);

        $item = ContentItem::create([
            'title' => $validated['title'],
            'type' => $validated['type'],
            'body' => $validated['body'],
            'category_id' => $validated['category_id'],
            'slug' => $this->uniqueSlug($validated['title']),
            'status' => ContentItem::STATUS_PENDING,
            'author_id' => $request->user()?->id,
        ]);

        // Синхронізація зв'язків M:M (медіафайли та тарифи акції)
        if (! empty($validated['media_files'])) {
            $item->mediaFiles()->sync($validated['media_files']);
        }
        if (! empty($validated['tariffs'])) {
            $item->tariffs()->sync($validated['tariffs']);
        }

        $item->load(self::WITH_RELATIONS);

        return response()->json([
            'status' => 'created',
            'data' => $item,
        ], 201);
    }

    /**
     * Display the specified content item.
     */
    public function show(string $id): JsonResponse
    {
        $item = ContentItem::with(self::WITH_RELATIONS)->find((int) $id);

        if ($item === null) {
            return $this->notFound();
        }

        return response()->json(['status' => 'success', 'data' => $item], 200);
    }

    /**
     * Update the specified content item (редагування → повторна модерація).
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $item = ContentItem::find((int) $id);

        if ($item === null) {
            return $this->notFound();
        }

        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'min:3', 'max:255'],
            'type' => ['sometimes', 'string', 'in:news,promotion'],
            'body' => ['sometimes', 'string', 'min:10'],
            'category_id' => ['sometimes', 'integer', 'exists:categories,id'],
            'media_files' => ['sometimes', 'array'],
            'media_files.*' => ['integer', 'exists:media_files,id'],
            'tariffs' => ['sometimes', 'array'],
            'tariffs.*' => ['integer', 'exists:tariffs,id'],
        ]);

        $item->update(collect($validated)->except(['media_files', 'tariffs'])->all());
        $item->status = ContentItem::STATUS_PENDING;
        $item->save();

        if (array_key_exists('media_files', $validated)) {
            $item->mediaFiles()->sync($validated['media_files']);
        }
        if (array_key_exists('tariffs', $validated)) {
            $item->tariffs()->sync($validated['tariffs']);
        }

        $item->load(self::WITH_RELATIONS);

        return response()->json([
            'status' => 'success',
            'data' => $item,
        ], 200);
    }

    /**
     * Remove the specified content item (каскадно видаляє ревізії та pivot-зв'язки).
     */
    public function destroy(string $id): JsonResponse
    {
        $item = ContentItem::find((int) $id);

        if ($item === null) {
            return $this->notFound();
        }

        $item->delete();

        return response()->json([
            'status' => 'deleted',
            'data' => ['id' => (int) $id],
        ], 200);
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

    private function notFound(): JsonResponse
    {
        return response()->json([
            'status' => 'error',
            'message' => 'Контент-матеріал із зазначеним ідентифікатором не знайдено.',
        ], 404);
    }
}
