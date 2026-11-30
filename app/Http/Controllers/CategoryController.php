<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    /**
     * Display a listing of categories (дерево розділів із лічильником матеріалів).
     */
    public function index(): JsonResponse
    {
        $categories = Category::query()
            ->with('parent:id,name,slug')
            ->withCount('contentItems')
            ->orderBy('sort_order')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $categories,
        ], 200);
    }

    /**
     * Display the specified category with its content items.
     */
    public function show(string $id): JsonResponse
    {
        $category = Category::with([
            'parent:id,name,slug',
            'children:id,name,slug,parent_id',
            'contentItems' => fn ($q) => $q->latest('created_at')->limit(20),
        ])->find((int) $id);

        if ($category === null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Категорію із зазначеним ідентифікатором не знайдено.',
            ], 404);
        }

        return response()->json(['status' => 'success', 'data' => $category], 200);
    }
}
