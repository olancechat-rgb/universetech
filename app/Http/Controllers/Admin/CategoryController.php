<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $parents = Category::query()->whereNull('parent_id')->withCount('products')->orderBy('position')->orderBy('name')->get();
        $children = Category::query()->whereNotNull('parent_id')->with(['parent', 'products' => fn ($q) => $q->active()])->get()->groupBy('parent_id');

        return view('admin.categories', [
            'parents' => $parents,
            'children' => $children,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
        ]);

        Category::query()->create([
            'name' => $validated['name'],
            'slug' => $this->uniqueSlug($validated['name']),
            'parent_id' => $validated['parent_id'] ?? null,
            'position' => (int) Category::query()->max('position') + 1,
            'is_active' => true,
        ]);

        return back()->with('success', $validated['name'].' category created.');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
        ]);

        $category->update(['name' => $validated['name']]);

        return back()->with('success', $category->name.' saved.');
    }

    public function toggle(Category $category): RedirectResponse
    {
        $category->update(['is_active' => ! $category->is_active]);

        return back()->with('success', $category->name.' is now '.($category->is_active ? 'visible' : 'hidden').' in the storefront menu.');
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $i = 2;
        while (Category::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
