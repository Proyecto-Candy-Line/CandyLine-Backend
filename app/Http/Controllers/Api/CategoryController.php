<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class CategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $categories = Category::query()
            ->when(
                ! $this->isAdmin($request),
                fn ($query) => $query->where('active', true)
            )
            ->orderBy('name')
            ->paginate($perPage);

        return response()->json($categories);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:250', 'unique:categories,name'],
            'description' => ['nullable', 'string', 'max:250'],
            'active' => ['sometimes', 'boolean'],
        ]);

        $category = Category::create($data);

        return response()->json([
            'message' => 'Categoría creada correctamente.',
            'data' => (new CategoryResource($category))->resolve($request),
        ], Response::HTTP_CREATED);
    }

    public function show(Request $request, Category $category): JsonResponse
    {
        abort_unless(
            $category->active || $this->isAdmin($request),
            Response::HTTP_NOT_FOUND
        );

        return response()->json((new CategoryResource($category))->resolve($request));
    }

    public function update(Request $request, Category $category): JsonResponse
    {
        $this->authorizeAdmin($request);

        $data = $request->validate([
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:250',
                Rule::unique('categories', 'name')->ignore($category->id),
            ],
            'description' => ['sometimes', 'nullable', 'string', 'max:250'],
            'active' => ['sometimes', 'boolean'],
        ]);

        $category->update($data);

        return response()->json([
            'message' => 'Categoría actualizada correctamente.',
            'data' => (new CategoryResource($category))->resolve($request),
        ], Response::HTTP_OK);
    }

    public function destroy(Request $request, Category $category): JsonResponse
    {
        $this->authorizeAdmin($request);

        $category->delete();

        return response()->json([
            'message' => 'Categoría eliminada correctamente.',
        ]);
    }

    private function isAdmin(Request $request): bool
    {
        return $request->user()?->role?->name === 'administrador';
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless(
            $this->isAdmin($request),
            Response::HTTP_FORBIDDEN
        );
    }
}