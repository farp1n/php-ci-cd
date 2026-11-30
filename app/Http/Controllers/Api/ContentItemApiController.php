<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ContentItemResource;
use App\Models\ContentItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use OpenApi\Attributes as OA;

class ContentItemApiController extends Controller
{
    private const WITH_RELATIONS = [
        'category:id,name,slug',
        'author:id,name',
        'mediaFiles:id,file_name,mime_type',
        'tariffs:id,name,monthly_fee',
    ];

    #[OA\Get(
        path: '/content-items',
        summary: 'Отримати список контент-матеріалів із фільтрами та пагінацією',
        tags: ['ContentItems'],
        parameters: [
            new OA\Parameter(name: 'type', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['news', 'promotion'])),
            new OA\Parameter(name: 'status', in: 'query', required: false, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'category_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Успішне отримання списку'),
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        $items = ContentItem::query()
            ->with(self::WITH_RELATIONS)
            ->when($request->query('type'), fn ($q, $type) => $q->where('type', $type))
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->when($request->query('category_id'), fn ($q, $id) => $q->where('category_id', $id))
            ->latest('created_at')
            ->paginate(15);

        return ContentItemResource::collection($items)->response();
    }

    #[OA\Post(
        path: '/content-items',
        summary: 'Створити контент-матеріал (редактор/адміністратор, Bearer-токен)',
        security: [['bearerAuth' => []]],
        tags: ['ContentItems'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['title', 'type', 'body', 'category_id'],
                properties: [
                    new OA\Property(property: 'title', type: 'string', example: 'Осіння акція на роумінг'),
                    new OA\Property(property: 'type', type: 'string', enum: ['news', 'promotion'], example: 'promotion'),
                    new OA\Property(property: 'body', type: 'string', example: 'Знижка 25% на всі пакети роумінгу.'),
                    new OA\Property(property: 'category_id', type: 'integer', example: 1),
                    new OA\Property(property: 'media_files', type: 'array', items: new OA\Items(type: 'integer'), example: [1, 2]),
                    new OA\Property(property: 'tariffs', type: 'array', items: new OA\Items(type: 'integer'), example: [1]),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Матеріал створено та направлено на модерацію'),
            new OA\Response(response: 401, description: 'Відсутній або недійсний токен'),
            new OA\Response(response: 403, description: 'Недостатньо прав (потрібна роль editor/administrator)'),
            new OA\Response(response: 422, description: 'Помилка валідації вхідних даних'),
        ]
    )]
    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', ContentItem::class);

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
            'author_id' => $request->user()->id,
        ]);

        $item->mediaFiles()->sync($validated['media_files'] ?? []);
        $item->tariffs()->sync($validated['tariffs'] ?? []);

        return (new ContentItemResource($item->load(self::WITH_RELATIONS)))
            ->response()
            ->setStatusCode(201);
    }

    #[OA\Get(
        path: '/content-items/{contentItem}',
        summary: 'Отримати деталі контент-матеріалу',
        tags: ['ContentItems'],
        parameters: [
            new OA\Parameter(name: 'contentItem', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Успішне отримання матеріалу'),
            new OA\Response(response: 404, description: 'Матеріал не знайдено'),
        ]
    )]
    public function show(ContentItem $contentItem): JsonResponse
    {
        return (new ContentItemResource($contentItem->load(self::WITH_RELATIONS)))->response();
    }

    #[OA\Put(
        path: '/content-items/{contentItem}',
        summary: 'Оновити контент-матеріал (автор або адміністратор)',
        security: [['bearerAuth' => []]],
        tags: ['ContentItems'],
        parameters: [
            new OA\Parameter(name: 'contentItem', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'title', type: 'string', example: 'Оновлена назва'),
                    new OA\Property(property: 'type', type: 'string', enum: ['news', 'promotion']),
                    new OA\Property(property: 'body', type: 'string'),
                    new OA\Property(property: 'category_id', type: 'integer'),
                    new OA\Property(property: 'media_files', type: 'array', items: new OA\Items(type: 'integer')),
                    new OA\Property(property: 'tariffs', type: 'array', items: new OA\Items(type: 'integer')),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Матеріал оновлено та направлено на повторну модерацію'),
            new OA\Response(response: 401, description: 'Відсутній або недійсний токен'),
            new OA\Response(response: 403, description: 'Редагувати може лише автор або адміністратор'),
            new OA\Response(response: 422, description: 'Помилка валідації вхідних даних'),
        ]
    )]
    public function update(Request $request, ContentItem $contentItem): JsonResponse
    {
        $this->authorize('update', $contentItem);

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

        $contentItem->update(collect($validated)->except(['media_files', 'tariffs'])->all());
        $contentItem->status = ContentItem::STATUS_PENDING;
        $contentItem->save();

        if (array_key_exists('media_files', $validated)) {
            $contentItem->mediaFiles()->sync($validated['media_files']);
        }
        if (array_key_exists('tariffs', $validated)) {
            $contentItem->tariffs()->sync($validated['tariffs']);
        }

        return (new ContentItemResource($contentItem->load(self::WITH_RELATIONS)))->response();
    }

    #[OA\Delete(
        path: '/content-items/{contentItem}',
        summary: 'Видалити контент-матеріал (автор або адміністратор, каскадно з ревізіями)',
        security: [['bearerAuth' => []]],
        tags: ['ContentItems'],
        parameters: [
            new OA\Parameter(name: 'contentItem', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Матеріал видалено'),
            new OA\Response(response: 401, description: 'Відсутній або недійсний токен'),
            new OA\Response(response: 403, description: 'Видаляти може лише автор або адміністратор'),
        ]
    )]
    public function destroy(ContentItem $contentItem): JsonResponse
    {
        $this->authorize('delete', $contentItem);

        $id = $contentItem->id;
        $contentItem->delete();

        return response()->json([
            'status' => 'deleted',
            'data' => ['id' => $id],
        ]);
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
