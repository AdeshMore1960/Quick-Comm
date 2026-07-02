<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductRequest;
use App\Models\Subcategory;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminTaxonomyController extends Controller
{
    public function categoriesIndex()
    {
        $categories = Category::query()
            ->with(['subcategories' => function ($query) {
                $query->orderBy('sort_order')->orderBy('name');
            }])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return response()->json($categories);
    }

    public function categoriesStore(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255|unique:categories,name',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'sometimes|boolean',
        ]);

        $category = Category::create([
            'name' => trim($data['name']),
            'slug' => $this->uniqueCategorySlug($data['name']),
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $data['is_active'] ?? true,
        ]);

        return response()->json($category, 201);
    }

    public function categoriesUpdate(Request $request, $id)
    {
        $category = Category::findOrFail($id);

        $data = $request->validate([
            'name' => 'sometimes|string|max:255|unique:categories,name,' . $category->id,
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'sometimes|boolean',
        ]);

        if (array_key_exists('name', $data)) {
            $category->name = trim($data['name']);
            $category->slug = $this->uniqueCategorySlug($data['name'], $category->id);
        }

        if (array_key_exists('sort_order', $data)) {
            $category->sort_order = (int) ($data['sort_order'] ?? 0);
        }

        if (array_key_exists('is_active', $data)) {
            $category->is_active = (bool) $data['is_active'];
        }

        $category->save();

        return response()->json($category);
    }

    public function categoriesDestroy($id)
    {
        $category = Category::findOrFail($id);

        $inUseByProducts = Product::query()->where('category_id', $category->id)->exists();
        $inUseByRequests = ProductRequest::query()->where('category_id', $category->id)->exists();

        if ($inUseByProducts || $inUseByRequests) {
            return response()->json([
                'message' => 'Category cannot be deleted because it is used by products or product requests.',
            ], 422);
        }

        $category->delete();

        return response()->json(['message' => 'Category deleted successfully.']);
    }

    public function subcategoriesStore(Request $request, $categoryId)
    {
        $category = Category::findOrFail($categoryId);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'specifications' => 'nullable|array',
            'specifications.*' => 'string|max:255',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'sometimes|boolean',
        ]);

        $exists = Subcategory::query()
            ->where('category_id', $category->id)
            ->whereRaw('LOWER(name) = ?', [strtolower(trim($data['name']))])
            ->exists();

        if ($exists) {
            return response()->json(['message' => 'Subcategory name already exists under this category.'], 422);
        }

        $subcategory = Subcategory::create([
            'category_id' => $category->id,
            'name' => trim($data['name']),
            'slug' => $this->uniqueSubcategorySlug($category->id, $data['name']),
            'specifications' => $this->normalizeSpecList($data['specifications'] ?? []),
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $data['is_active'] ?? true,
        ]);

        return response()->json($subcategory, 201);
    }

    public function subcategoriesUpdate(Request $request, $id)
    {
        $subcategory = Subcategory::findOrFail($id);

        $data = $request->validate([
            'name' => 'sometimes|string|max:255',
            'category_id' => 'sometimes|integer|exists:categories,id',
            'specifications' => 'nullable|array',
            'specifications.*' => 'string|max:255',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'sometimes|boolean',
        ]);

        $targetCategoryId = (int) ($data['category_id'] ?? $subcategory->category_id);
        $targetName = trim($data['name'] ?? $subcategory->name);

        $duplicate = Subcategory::query()
            ->where('id', '!=', $subcategory->id)
            ->where('category_id', $targetCategoryId)
            ->whereRaw('LOWER(name) = ?', [strtolower($targetName)])
            ->exists();

        if ($duplicate) {
            return response()->json(['message' => 'Subcategory name already exists under this category.'], 422);
        }

        if (array_key_exists('category_id', $data)) {
            $subcategory->category_id = $targetCategoryId;
        }

        if (array_key_exists('name', $data)) {
            $subcategory->name = $targetName;
        }

        if (array_key_exists('category_id', $data) || array_key_exists('name', $data)) {
            $subcategory->slug = $this->uniqueSubcategorySlug($subcategory->category_id, $subcategory->name, $subcategory->id);
        }

        if (array_key_exists('specifications', $data)) {
            $subcategory->specifications = $this->normalizeSpecList($data['specifications'] ?? []);
        }

        if (array_key_exists('sort_order', $data)) {
            $subcategory->sort_order = (int) ($data['sort_order'] ?? 0);
        }

        if (array_key_exists('is_active', $data)) {
            $subcategory->is_active = (bool) $data['is_active'];
        }

        $subcategory->save();

        return response()->json($subcategory);
    }

    public function subcategoriesDestroy($id)
    {
        $subcategory = Subcategory::findOrFail($id);

        $inUseByProducts = Product::query()->where('subcategory_id', $subcategory->id)->exists();
        $inUseByRequests = ProductRequest::query()->where('subcategory_id', $subcategory->id)->exists();

        if ($inUseByProducts || $inUseByRequests) {
            return response()->json([
                'message' => 'Subcategory cannot be deleted because it is used by products or product requests.',
            ], 422);
        }

        $subcategory->delete();

        return response()->json(['message' => 'Subcategory deleted successfully.']);
    }

    private function normalizeSpecList(array $specifications): array
    {
        $seen = [];
        $result = [];

        foreach ($specifications as $spec) {
            $value = trim((string) $spec);
            if ($value === '') {
                continue;
            }

            $key = strtolower($value);
            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $result[] = $value;
        }

        return array_values($result);
    }

    private function uniqueCategorySlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $counter = 2;

        while (
            Category::query()
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    private function uniqueSubcategorySlug(int $categoryId, string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'subcategory';
        $slug = $base;
        $counter = 2;

        while (
            Subcategory::query()
                ->where('category_id', $categoryId)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }
}
