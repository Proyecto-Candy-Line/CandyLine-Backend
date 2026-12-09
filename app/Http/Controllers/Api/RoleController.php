<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class RoleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        return response()->json(
            Role::withCount('users')->paginate($perPage)
        );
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
                'name' => ['required', 'string', 'max:250', 'unique:roles,name'],
                'description' => ['nullable', 'string', 'max:250'],
            ], [
                'name.required' => 'El nombre del rol es obligatorio.',
                'name.string' => 'El nombre del rol debe ser texto.',
                'name.max' => 'El nombre del rol no puede superar los 250 caracteres.',
                'name.unique' => 'Ya existe un rol con ese nombre.',

                'description.string' => 'La descripción debe ser texto.',
                'description.max' => 'La descripción no puede superar los 250 caracteres.',
            ]);

            $role = Role::create($data);
        } catch (ValidationException $exception) {
            return response()->json([
                'error' => 'No se pudo crear el rol.',
                'errors' => $exception->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'message' => 'Rol creado correctamente.',
            'data' => $role->loadCount('users'),
        ], Response::HTTP_CREATED);
    }

    public function show(Role $role): JsonResponse
    {
        return response()->json(
            $role->loadCount('users')
        );
    }

    public function update(Request $request, Role $role): JsonResponse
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
                    Rule::unique('roles', 'name')->ignore($role->id),
                ],
                'description' => ['sometimes', 'nullable', 'string', 'max:250'],
            ], [
                'name.required' => 'El nombre del rol no puede estar vacío.',
                'name.string' => 'El nombre del rol debe ser texto.',
                'name.max' => 'El nombre del rol no puede superar los 250 caracteres.',
                'name.unique' => 'Ya existe otro rol con ese nombre.',

                'description.string' => 'La descripción debe ser texto.',
                'description.max' => 'La descripción no puede superar los 250 caracteres.',
            ]);

            $role->update($data);
        } catch (ValidationException $exception) {
            return response()->json([
                'error' => 'No se pudo actualizar el rol.',
                'errors' => $exception->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'message' => 'Rol actualizado correctamente.',
            'data' => $role->loadCount('users'),
        ], Response::HTTP_OK);
    }

    public function destroy(Role $role): JsonResponse
    {
        if ($role->users()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar el rol porque tiene usuarios asociados.',
            ], Response::HTTP_CONFLICT);
        }

        $role->delete();

        return response()->json([
            'message' => 'Rol eliminado correctamente.',
        ], Response::HTTP_OK);
    }
}
