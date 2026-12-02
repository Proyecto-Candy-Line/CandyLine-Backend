<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class RoleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        return response()->json(
            Role::withCount('users')->paginate($perPage)
        );
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:250', 'unique:roles,name'],
            'description' => ['nullable', 'string', 'max:250'],
        ]);

        $role = Role::create($data);

        return response()->json([
            'message' => 'Rol creado correctamente.',
            'data' => $role->loadCount('users'),
        ], Response::HTTP_CREATED);
    }

    public function show(Request $request, Role $role): JsonResponse
    {
        $this->authorizeAdmin($request);

        return response()->json(
            $role->loadCount('users')
        );
    }

    public function update(Request $request, Role $role): JsonResponse
    {
        $this->authorizeAdmin($request);

        $data = $request->validate([
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:250',
                Rule::unique('roles', 'name')->ignore($role->id),
            ],
            'description' => ['sometimes', 'nullable', 'string', 'max:250'],
        ]);

        $role->update($data);

        return response()->json([
            'message' => 'Rol actualizado correctamente.',
            'data' => $role->loadCount('users'),
        ]);
    }

    public function destroy(Request $request, Role $role): JsonResponse
    {
        $this->authorizeAdmin($request);

        if ($role->users()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar el rol porque tiene usuarios asociados.',
            ], Response::HTTP_CONFLICT);
        }

        $role->delete();

        return response()->json([
            'message' => 'Rol eliminado correctamente.',
        ]);
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless(
            $request->user()?->role?->name === 'administrador',
            Response::HTTP_FORBIDDEN
        );
    }
}