<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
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
        if (trim($request->getContent()) === '') {
            return response()->json([
                'error' => 'El cuerpo de la solicitud está vacío.',
            ], Response::HTTP_BAD_REQUEST);
        }

        try {
            $data = $request->validate([
                'name' => ['required', 'string', 'max:250', 'unique:categories,name'],
                'description' => ['nullable', 'string', 'max:250'],
                'active' => ['sometimes', 'boolean'],
            ], [
                'name.required' => 'El nombre es obligatorio.',
                'name.string' => 'El nombre debe ser texto.',
                'name.max' => 'El nombre no puede superar los 250 caracteres.',
                'name.unique' => 'Ya existe una categoría con ese nombre.',

                'description.string' => 'La descripción debe ser texto.',
                'description.max' => 'La descripción no puede superar los 250 caracteres.',

                'active.boolean' => 'El campo activo debe ser verdadero o falso.',
            ]);

            $category = Category::create($data);
        } catch (ValidationException $exception) {
            return response()->json([
                'error' => 'No se pudo crear la categoría.',
                'errors' => $exception->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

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
        if (trim($request->getContent()) === '') {
            return response()->json([
                'error' => 'El cuerpo de la solicitud está vacío.',
            ], Response::HTTP_BAD_REQUEST);
        }

        try {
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
            ], [
                'name.required' => 'El nombre no puede estar vacío.',
                'name.string' => 'El nombre debe ser texto.',
                'name.max' => 'El nombre no puede superar los 250 caracteres.',
                'name.unique' => 'Ya existe otra categoría con ese nombre.',

                'description.string' => 'La descripción debe ser texto.',
                'description.max' => 'La descripción no puede superar los 250 caracteres.',

                'active.boolean' => 'El campo activo debe ser verdadero o falso.',
            ]);

            $category->update($data);
        } catch (ValidationException $exception) {
            return response()->json([
                'error' => 'No se pudo actualizar la categoría.',
                'errors' => $exception->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'message' => 'Categoría actualizada correctamente.',
            'data' => (new CategoryResource($category))->resolve($request),
        ], Response::HTTP_OK);
    }

    public function destroy(Category $category): JsonResponse
    {
        $category->delete();

        return response()->json([
            'message' => 'Categoría eliminada permanentemente.',
        ], Response::HTTP_OK);
    }

    private function isAdmin(Request $request): bool
    {
        return $request->user()?->role?->name === 'administrador';
    }
}
