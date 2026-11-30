<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\ContentItem\StoreContentItemRequest;
use App\Http\Requests\ContentItem\UpdateContentItemRequest;
use App\Models\Category;
use App\Models\ContentItem;
use App\Models\MediaFile;
use App\Models\Tariff;
use App\Services\ContentItemService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContentItemController extends Controller
{
    public function __construct(
        private readonly ContentItemService $contentItemService,
    ) {}

    /**
     * Display a listing of the content items (з пагінацією та фільтрами).
     */
    public function index(Request $request): JsonResponse|View
    {
        $items = $this->contentItemService->getPaginatedList(
            filters: $request->only(['type', 'status', 'category_id']),
            perPage: 10,
        );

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
    public function store(StoreContentItemRequest $request): JsonResponse|RedirectResponse
    {
        $this->authorize('create', ContentItem::class);

        $item = $this->contentItemService->createItem(
            $request->validated(),
            $request->user(),
        );

        if ($request->expectsJson()) {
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
        $contentItem->load([
            'category:id,name,slug',
            'author:id,name',
            'mediaFiles:id,file_name,alt_text,mime_type',
            'tariffs:id,name,monthly_fee',
            'revisions:id,content_item_id,editor_id,body,created_at',
        ]);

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
    public function update(UpdateContentItemRequest $request, ContentItem $contentItem): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $contentItem);

        $item = $this->contentItemService->updateItem($contentItem, $request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'data' => $item,
            ], 200);
        }

        return redirect()->route('content-items.index')
            ->with('success', 'Матеріал «'.$item->title.'» оновлено та відправлено на повторну модерацію.');
    }

    /**
     * Remove the specified content item (каскадно видаляє ревізії та pivot-зв'язки).
     */
    public function destroy(Request $request, ContentItem $contentItem): JsonResponse|RedirectResponse
    {
        $this->authorize('delete', $contentItem);

        $this->contentItemService->deleteItem($contentItem);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'deleted',
                'data' => ['id' => $contentItem->id],
            ], 200);
        }

        return redirect()->route('content-items.index')
            ->with('success', 'Матеріал успішно видалено.');
    }

    /**
     * Дані для випадаючих списків та чекбоксів форми.
     *
     * @return array{categories: Collection, mediaFiles: Collection, tariffs: Collection, item: ?ContentItem}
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
}
