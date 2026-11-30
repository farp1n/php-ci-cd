<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryController extends Controller
{
    /**
     * Display a listing of categories (дерево розділів із лічильником матеріалів).
     */
    public function index(): View
    {
        $categories = Category::query()
            ->with('parent:id,name,slug')
            ->withCount('contentItems')
            ->orderBy('sort_order')
            ->get();

        return view('categories.index', compact('categories'));
    }

    /**
     * Show the form for creating a new category.
     */
    public function create(): View
    {
        return view('categories.create', $this->formData());
    }

    /**
     * Store a newly created category.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());

        Category::create([
            'name' => $validated['name'],
            'slug' => $validated['slug'] ?? $this->uniqueSlug($validated['name']),
            'parent_id' => $validated['parent_id'] ?? null,
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        return redirect()->route('categories.index')
            ->with('success', 'Категорію «'.$validated['name'].'» створено.');
    }

    /**
     * Display the specified category with its content items.
     */
    public function show(Category $category): View
    {
        $category->load([
            'parent:id,name,slug',
            'children:id,name,slug,parent_id',
            'contentItems' => fn ($q) => $q->latest('created_at')->limit(20),
        ]);

        return view('categories.show', ['category' => $category]);
    }

    /**
     * Show the form for editing the category.
     */
    public function edit(Category $category): View
    {
        return view('categories.edit', $this->formData($category));
    }

    /**
     * Update the specified category.
     */
    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate($this->rules());

        $category->update([
            'name' => $validated['name'],
            'slug' => $validated['slug'] ?? $category->slug,
            'parent_id' => $validated['parent_id'] ?? null,
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        return redirect()->route('categories.index')
            ->with('success', 'Категорію «'.$category->name.'» оновлено.');
    }

    /**
     * Remove the specified category.
     */
    public function destroy(Category $category): RedirectResponse
    {
        $category->delete();

        return redirect()->route('categories.index')
            ->with('success', 'Категорію успішно видалено.');
    }

    /**
     * @return array{categories: Collection, category: ?Category}
     */
    private function formData(?Category $category = null): array
    {
        return [
            // Батьківські категорії для випадаючого списку (без самої категорії)
            'categories' => Category::when($category, fn ($q) => $q->where('id', '!=', $category->id))
                ->orderBy('name')
                ->get(),
            'category' => $category,
        ];
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }

    private function uniqueSlug(string $name): string
    {
        $slug = Str::slug($name);
        $candidate = $slug;
        $i = 2;

        while (Category::where('slug', $candidate)->exists()) {
            $candidate = $slug.'-'.$i;
            $i++;
        }

        return $candidate;
    }
}
