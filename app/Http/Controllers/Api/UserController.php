<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        return response()->json(
            User::with('role:id,name,description')->paginate($perPage)
        );
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'lastname' => ['sometimes', 'string', 'max:100'],
            'phone' => ['sometimes', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'active' => ['sometimes', 'boolean'],
        ],
        [
        'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
        'email.unique' => 'El correo electrónico ya está en uso.',
        'role_id.exists' => 'El rol seleccionado no es válido.',
        ]);

        $user = new User();
        $user->name = $data['name'];
        $user->lastname = $data['lastname'] ?? null;
        $user->phone = $data['phone'] ?? null;
        $user->email = $data['email'];
        $user->password = $data['password'];
        $user->role_id = $data['role_id'];

        if (array_key_exists('active', $data)) {
            $user->active = $data['active'];
        }

        $user->save();
        $user->refresh()->load('role:id,name,description');

        return response()->json([
            'message' => 'Usuario creado correctamente.',
            'data' => (new UserResource($user))->resolve($request),
        ], Response::HTTP_CREATED);
    }

    public function show(Request $request, User $user): JsonResponse
    {
        $this->authorizeAdmin($request);

        return response()->json(
            $user->load('role:id,name,description')
        );
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $this->authorizeAdmin($request);

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'lastname' => ['sometimes', 'string', 'max:100'],
            'phone' => ['sometimes', 'string', 'max:20'],
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'password' => ['sometimes', 'required', 'string', 'min:8'],
            'role_id' => ['sometimes', 'required', 'integer', 'exists:roles,id'],
            'active' => ['sometimes', 'boolean'],
            
        ],
        [
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'email.unique' => 'El correo electrónico ya está en uso.',
            'role_id.exists' => 'El rol seleccionado no es válido.',
        ]);

        foreach (['name', 'lastname', 'phone', 'email', 'password', 'active', 'role_id'] as $field) {
            if (array_key_exists($field, $data)) {
                $user->{$field} = $data[$field];
            }
        }

        $user->save();
        $user->refresh()->load('role:id,name,description');

        return response()->json([
            'message' => 'Usuario actualizado correctamente.',
            'data' => (new UserResource($user))->resolve($request),
        ], Response::HTTP_OK);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        $this->authorizeAdmin($request);

        $user->delete();

        return response()->json([
            'message' => 'Usuario eliminado correctamente.',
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