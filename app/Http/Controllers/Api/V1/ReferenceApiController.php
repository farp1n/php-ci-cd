<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\Tariff;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

/**
 * Публічні read-only ендпоінти довідкових сутностей API v1.
 */
class ReferenceApiController extends Controller
{
    #[OA\Get(path: '/tariffs', summary: 'Список тарифних пакетів', tags: ['Tariffs'], responses: [new OA\Response(response: 200, description: 'OK')])]
    public function tariffs(Request $request): JsonResponse
    {
        $tariffs = Tariff::query()
            ->with('services:id,code,name,price')
            ->when(! $request->boolean('include_archived'), fn ($q) => $q->where('is_archived', false))
            ->orderBy('monthly_fee')
            ->get();

        return response()->json(['status' => 'success', 'data' => $tariffs]);
    }

    #[OA\Get(path: '/services', summary: 'Список додаткових послуг', tags: ['Services'], responses: [new OA\Response(response: 200, description: 'OK')])]
    public function services(Request $request): JsonResponse
    {
        $services = Service::query()
            ->with('tariffs:id,name,monthly_fee')
            ->when(! $request->boolean('include_inactive'), fn ($q) => $q->where('is_active', true))
            ->orderBy('price')
            ->get();

        return response()->json(['status' => 'success', 'data' => $services]);
    }

    #[OA\Get(path: '/categories', summary: 'Список категорій контенту', tags: ['Categories'], responses: [new OA\Response(response: 200, description: 'OK')])]
    public function categories(): JsonResponse
    {
        $categories = Category::query()
            ->with('parent:id,name,slug')
            ->withCount('contentItems')
            ->orderBy('sort_order')
            ->get();

        return response()->json(['status' => 'success', 'data' => $categories]);
    }

    #[OA\Get(path: '/subscriptions', summary: 'Список підписок абонентів', tags: ['Subscriptions'], responses: [new OA\Response(response: 200, description: 'OK')])]
    public function subscriptions(Request $request): JsonResponse
    {
        $subscriptions = Subscription::query()
            ->with(['user:id,name,email,phone_number', 'service:id,code,name,price'])
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->latest('created_at')
            ->paginate(20);

        return response()->json(['status' => 'success', 'data' => $subscriptions]);
    }
}
