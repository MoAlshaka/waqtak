<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $categories = Category::where('user_id', $request->user()->id)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return response()->json(['categories' => CategoryResource::collection($categories)]);
    }

    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $category = Category::create([
            'user_id' => $request->user()->id,
            'name' => $request->string('name'),
            'color' => $request->input('color', '#5B8CFF'),
            'icon' => $request->input('icon', 'tag'),
            'sort_order' => (int) $request->input('sort_order', 0),
        ]);

        return response()->json(['category' => new CategoryResource($category)], 201);
    }

    public function update(StoreCategoryRequest $request, Category $category): JsonResponse
    {
        abort_unless($category->user_id === $request->user()->id, 404);

        $category->update($request->only(['name', 'color', 'icon', 'sort_order']));

        return response()->json(['category' => new CategoryResource($category->fresh())]);
    }

    public function destroy(Request $request, Category $category): JsonResponse
    {
        abort_unless($category->user_id === $request->user()->id, 404);

        $category->delete();

        return response()->json(['message' => 'Category deleted.']);
    }
}
