<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

class TariffController extends Controller
{
    /**
     * Каталог тарифних планів оператора (in-memory, ЛР №6 → Eloquent).
     */
    private array $tariffs = [
        [
            'id' => 1,
            'name' => 'Базовий',
            'monthly_fee' => 150.00,
            'data_limit_gb' => 20,
            'minutes' => 300,
            'sms' => 100,
            'is_archived' => false,
        ],
        [
            'id' => 2,
            'name' => 'Стандарт',
            'monthly_fee' => 250.00,
            'data_limit_gb' => 50,
            'minutes' => 1000,
            'sms' => 500,
            'is_archived' => false,
        ],
        [
            'id' => 3,
            'name' => 'Преміум',
            'monthly_fee' => 400.00,
            'data_limit_gb' => null,
            'minutes' => null,
            'sms' => null,
            'is_archived' => false,
        ],
    ];

    /**
     * Display a listing of tariffs for subscribers.
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => $this->tariffs,
        ], 200);
    }

    /**
     * Display the specified tariff.
     */
    public function show(string $id): JsonResponse
    {
        $tariffId = (int) $id;

        foreach ($this->tariffs as $tariff) {
            if ($tariff['id'] === $tariffId) {
                return response()->json(['status' => 'success', 'data' => $tariff], 200);
            }
        }

        return response()->json([
            'status' => 'error',
            'message' => 'Тариф із зазначеним ідентифікатором не знайдено.',
        ], 404);
    }
}
