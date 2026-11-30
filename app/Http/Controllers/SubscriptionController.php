<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Subscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    /**
     * Display a listing of subscriptions (із фільтрами за статусом/користувачем).
     */
    public function index(Request $request): JsonResponse
    {
        $subscriptions = Subscription::query()
            ->with([
                'user:id,name,email,phone_number',
                'service:id,code,name,price',
            ])
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->when($request->query('user_id'), fn ($q, $id) => $q->where('user_id', $id))
            ->latest('created_at')
            ->paginate(20);

        return response()->json([
            'status' => 'success',
            'data' => $subscriptions,
        ], 200);
    }

    /**
     * Display the specified subscription.
     */
    public function show(string $id): JsonResponse
    {
        $subscription = Subscription::with([
            'user:id,name,email,phone_number',
            'service:id,code,name,price',
        ])->find((int) $id);

        if ($subscription === null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Підписку із зазначеним ідентифікатором не знайдено.',
            ], 404);
        }

        return response()->json(['status' => 'success', 'data' => $subscription], 200);
    }
}
