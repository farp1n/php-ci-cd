<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\ContentItem;
use App\Models\MediaFile;
use App\Models\Tariff;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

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
    public function index(Request $request): JsonResponse|View
    {
        $items = ContentItem::query()
            ->with(self::WITH_RELATIONS)
            ->when($request->query('type'), fn ($q, $type) => $q->where('type', $type))
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->when($request->query('category_id'), fn ($q, $id) => $q->where('category_id', $id))
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString();

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'data' => $items,
            ], 200);
        }

        return view('content-items.index', compact('items'));
    }

    /**
     * Show the form for creating a new content item.
     */
    public function create(): View
    {
        $this->authorize('create', ContentItem::class);

        return view('content-items.create', $this->formData());
    }

    /**
     * Store a newly created content item (статус pending — на модерацію).
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $this->authorize('create', ContentItem::class);

        $validated = $request->validate($this->rules());

        $item = ContentItem::create([
            'title' => $validated['title'],
            'type' => $validated['type'],
            'body' => $validated['body'],
            'category_id' => $validated['category_id'],
            'slug' => $this->uniqueSlug($validated['title']),
            'status' => ContentItem::STATUS_PENDING,
            'author_id' => auth()->id(),
        ]);

        // Синхронізація зв'язків M:M (медіафайли та тарифи акції)
        $item->mediaFiles()->sync($validated['media_files'] ?? []);
        $item->tariffs()->sync($validated['tariffs'] ?? []);

        if ($request->expectsJson()) {
            $item->load(self::WITH_RELATIONS);

            return response()->json([
                'status' => 'created',
                'data' => $item,
            ], 201);
        }

        return redirect()->route('content-items.index')
            ->with('success', 'Матеріал «'.$item->title.'» створено та відправлено на модерацію.');
    }

    /**
     * Display the specified content item.
     */
    public function show(Request $request, ContentItem $contentItem): JsonResponse|View
    {
        $contentItem->load(self::WITH_RELATIONS);
        $contentItem->load('revisions:id,content_item_id,editor_id,body,created_at');

        if ($request->expectsJson()) {
            return response()->json(['status' => 'success', 'data' => $contentItem], 200);
        }

        return view('content-items.show', ['item' => $contentItem]);
    }

    /**
     * Show the form for editing the content item.
     */
    public function edit(ContentItem $contentItem): View
    {
        $this->authorize('update', $contentItem);

        $contentItem->load(['mediaFiles:id', 'tariffs:id']);

        return view('content-items.edit', $this->formData($contentItem));
    }

    /**
     * Update the specified content item (редагування → повторна модерація).
     */
    public function update(Request $request, ContentItem $contentItem): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $contentItem);

        $validated = $request->validate($this->rules(partial: true));

        $contentItem->update(collect($validated)->except(['media_files', 'tariffs'])->all());
        $contentItem->status = ContentItem::STATUS_PENDING;
        $contentItem->save();

        if (array_key_exists('media_files', $validated)) {
            $contentItem->mediaFiles()->sync($validated['media_files']);
        }
        if (array_key_exists('tariffs', $validated)) {
            $contentItem->tariffs()->sync($validated['tariffs']);
        }

        if ($request->expectsJson()) {
            $contentItem->load(self::WITH_RELATIONS);

            return response()->json([
                'status' => 'success',
                'data' => $contentItem,
            ], 200);
        }

        return redirect()->route('content-items.index')
            ->with('success', 'Матеріал «'.$contentItem->title.'» оновлено та відправлено на повторну модерацію.');
    }

    /**
     * Remove the specified content item (каскадно видаляє ревізії та pivot-зв'язки).
     */
    public function destroy(Request $request, ContentItem $contentItem): JsonResponse|RedirectResponse
    {
        $this->authorize('delete', $contentItem);

        $id = $contentItem->id;
        $contentItem->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'deleted',
                'data' => ['id' => $id],
            ], 200);
        }

        return redirect()->route('content-items.index')
            ->with('success', 'Матеріал успішно видалено.');
    }

    /**
     * Дані для випадаючих списків та чекбоксів форми.
     *
     * @return array{categories: Collection, mediaFiles: Collection, tariffs: Collection}
     */
    private function formData(?ContentItem $item = null): array
    {
        return [
            'categories' => Category::orderBy('name')->get(),
            'mediaFiles' => MediaFile::orderBy('file_name')->get(),
            'tariffs' => Tariff::where('is_archived', false)->orderBy('monthly_fee')->get(),
            'item' => $item,
        ];
    }

    /**
     * Правила валідації полів матеріалу.
     *
     * @return array<string, array<int, string>>
     */
    private function rules(bool $partial = false): array
    {
        return [
            'title' => [$partial ? 'sometimes' : 'required', 'string', 'min:3', 'max:255'],
            'type' => [$partial ? 'sometimes' : 'required', 'string', 'in:news,promotion'],
            'body' => [$partial ? 'sometimes' : 'required', 'string', 'min:10'],
            'category_id' => [$partial ? 'sometimes' : 'required', 'integer', 'exists:categories,id'],
            'media_files' => ['nullable', 'array'],
            'media_files.*' => ['integer', 'exists:media_files,id'],
            'tariffs' => ['nullable', 'array'],
            'tariffs.*' => ['integer', 'exists:tariffs,id'],
        ];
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
