<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ContentItem\StoreContentItemRequest;
use App\Http\Requests\ContentItem\UpdateContentItemRequest;
use App\Http\Resources\ContentItemResource;
use App\Models\ContentItem;
use App\Services\ContentItemService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

class ContentItemApiController extends Controller
{
    public function __construct(
        private readonly ContentItemService $contentItemService,
    ) {}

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
    public function index(Request $request): AnonymousResourceCollection
    {
        $items = $this->contentItemService->getPaginatedList(
            filters: $request->only(['type', 'status', 'category_id']),
            perPage: 15,
        );

        return ContentItemResource::collection($items);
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
    public function store(StoreContentItemRequest $request): JsonResponse
    {
        $this->authorize('create', ContentItem::class);

        $item = $this->contentItemService->createItem(
            $request->validated(),
            $request->user(),
        );

        return (new ContentItemResource($item))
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
    public function show(ContentItem $contentItem): ContentItemResource
    {
        return new ContentItemResource(
            $contentItem->load([
                'category:id,name,slug',
                'author:id,name',
                'mediaFiles:id,file_name,mime_type',
                'tariffs:id,name,monthly_fee',
            ])
        );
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
    public function update(UpdateContentItemRequest $request, ContentItem $contentItem): ContentItemResource
    {
        $this->authorize('update', $contentItem);

        $item = $this->contentItemService->updateItem($contentItem, $request->validated());

        return new ContentItemResource($item);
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

        $this->contentItemService->deleteItem($contentItem);

        return response()->json([
            'status' => 'deleted',
            'data' => ['id' => $contentItem->id],
        ]);
    }
}
