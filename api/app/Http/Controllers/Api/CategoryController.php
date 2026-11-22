<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    /**
     * GET /api/products/categories
     *
     * Returns top-level active categories with their active subcategories
     * nested under `children` (up to 3 levels deep).
     */
    public function index(Request $request): JsonResponse
    {
        $query = Category::query()
            ->active()
            ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
            ->with([
                'children' => fn ($q) => $q->active()
                    ->withCount(['products' => fn ($p) => $p->where('is_active', true)])
                    ->with([
                        'children' => fn ($q2) => $q2->active()
                            ->withCount(['products' => fn ($p2) => $p2->where('is_active', true)]),
                    ]),
            ])
            ->orderBy('sort_order')
            ->orderBy('name');

        if (! $request->boolean('flat')) {
            $query->whereNull('parent_id');
        }

        return response()->json(CategoryResource::collection($query->get()));
    }

    /**
     * GET /api/products/category/{category}
     */
    public function products(Category $category, Request $request): JsonResponse
    {
        $request->merge(['category' => $category->slug]);

        return app(ProductController::class)->index($request);
    }
}
