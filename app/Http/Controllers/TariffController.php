<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Tariff;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TariffController extends Controller
{
    /**
     * Display a listing of tariffs (активні, із сумісними послугами).
     */
    public function index(Request $request): JsonResponse
    {
        $tariffs = Tariff::query()
            ->with('services:id,code,name,price')
            ->when(! $request->boolean('include_archived'), fn ($q) => $q->where('is_archived', false))
            ->orderBy('monthly_fee')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $tariffs,
        ], 200);
    }

    /**
     * Display the specified tariff.
     */
    public function show(string $id): JsonResponse
    {
        $tariff = Tariff::with([
            'services:id,code,name,price',
            'contentItems:id,type,title,status',
        ])->find((int) $id);

        if ($tariff === null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Тариф із зазначеним ідентифікатором не знайдено.',
            ], 404);
        }

        return response()->json(['status' => 'success', 'data' => $tariff], 200);
    }
}
