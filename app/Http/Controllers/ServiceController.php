<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    /**
     * Display a listing of services (активні додаткові послуги оператора).
     */
    public function index(Request $request): JsonResponse
    {
        $services = Service::query()
            ->with('tariffs:id,name,monthly_fee')
            ->when(! $request->boolean('include_inactive'), fn ($q) => $q->where('is_active', true))
            ->orderBy('price')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $services,
        ], 200);
    }

    /**
     * Display the specified service.
     */
    public function show(string $id): JsonResponse
    {
        $service = Service::with('tariffs:id,name,monthly_fee')->find((int) $id);

        if ($service === null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Послугу із зазначеним ідентифікатором не знайдено.',
            ], 404);
        }

        return response()->json(['status' => 'success', 'data' => $service], 200);
    }
}
