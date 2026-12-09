<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $users = User::with('role:id,name,description')
            ->paginate($perPage);

        return UserResource::collection($users)->response();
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
                'name' => ['required', 'string', 'max:100'],
                'lastname' => ['sometimes', 'nullable', 'string', 'max:100'],
                'phone' => ['sometimes', 'nullable', 'string', 'max:20', 'phone:CO,INTERNATIONAL',],
                'email' => ['required', 'email', 'max:150', 'unique:users,email'],
                'password' => ['required', 'string', 'min:8', 'max:250'],
                'role_id' => ['required', 'integer', 'exists:roles,id'],
                'active' => ['sometimes', 'boolean'],
            ], [
                'name.required' => 'El nombre es obligatorio.',
                'name.string' => 'El nombre debe ser texto.',
                'name.max' => 'El nombre no puede superar los 100 caracteres.',

                'lastname.string' => 'El apellido debe ser texto.',
                'lastname.max' => 'El apellido no puede superar los 100 caracteres.',

                'phone.string' => 'El teléfono debe ser formato valido.',
                'phone.max' => 'El teléfono no puede superar los 20 caracteres.',
                'phone.phone' => 'El teléfono no tiene un formato válido.',

                'email.required' => 'El correo electrónico es obligatorio.',
                'email.email' => 'El correo electrónico no tiene un formato válido.',
                'email.max' => 'El correo electrónico no puede superar los 150 caracteres.',
                'email.unique' => 'El correo electrónico ya está en uso.',

                'password.required' => 'La contraseña es obligatoria.',
                'password.string' => 'La contraseña debe ser texto.',
                'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
                'password.max' => 'La contraseña no puede superar los 250 caracteres.',

                'role_id.required' => 'El rol es obligatorio.',
                'role_id.integer' => 'El rol debe ser un identificador válido.',
                'role_id.exists' => 'El rol seleccionado no existe.',

                'active.boolean' => 'El estado activo debe ser verdadero o falso.',
            ]);

            $user = new User;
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
        } catch (ValidationException $exception) {
            return response()->json([
                'error' => 'No se pudo crear el usuario.',
                'errors' => $exception->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'message' => 'Usuario creado correctamente.',
            'data' => (new UserResource($user))->resolve($request),
        ], Response::HTTP_CREATED);
    }

    public function show(Request $request, User $user): JsonResponse
    {
        $user->load('role:id,name,description');

        return response()->json(
            (new UserResource($user))->resolve($request)
        );
    }

    public function update(Request $request, User $user): JsonResponse
    {
        if (trim($request->getContent()) === '') {
            return response()->json([
                'error' => 'El cuerpo de la solicitud está vacío.',
            ], Response::HTTP_BAD_REQUEST);
        }

        try {
            $data = $request->validate([
                'name' => ['sometimes', 'required', 'string', 'max:100'],
                'lastname' => ['sometimes', 'nullable', 'string', 'max:100'],
                'phone' => ['sometimes', 'nullable', 'string', 'max:20', 'phone:CO,INTERNATIONAL'],
                'email' => [
                    'sometimes',
                    'required',
                    'email',
                    'max:150',
                    Rule::unique('users', 'email')->ignore($user->id),
                ],
                'password' => ['sometimes', 'required', 'string', 'min:8', 'max:250'],
                'role_id' => ['sometimes', 'required', 'integer', 'exists:roles,id'],
                'active' => ['sometimes', 'boolean'],
            ], [
                'name.required' => 'El nombre no puede estar vacío.',
                'name.string' => 'El nombre debe ser texto.',
                'name.max' => 'El nombre no puede superar los 100 caracteres.',

                'lastname.string' => 'El apellido debe ser texto.',
                'lastname.max' => 'El apellido no puede superar los 100 caracteres.',

                'phone.string' => 'El teléfono debe tener un formato válido.',
                'phone.max' => 'El teléfono no puede superar los 20 caracteres.',
                'phone.phone' => 'El teléfono no tiene un formato válido.',

                'email.required' => 'El correo electrónico no puede estar vacío.',
                'email.email' => 'El correo electrónico no tiene un formato válido.',
                'email.max' => 'El correo electrónico no puede superar los 150 caracteres.',
                'email.unique' => 'El correo electrónico ya está en uso.',

                'password.required' => 'La contraseña no puede estar vacía.',
                'password.string' => 'La contraseña debe ser texto.',
                'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
                'password.max' => 'La contraseña no puede superar los 250 caracteres.',

                'role_id.required' => 'El rol no puede estar vacío.',
                'role_id.integer' => 'El rol debe ser un identificador válido.',
                'role_id.exists' => 'El rol seleccionado no existe.',

                'active.boolean' => 'El estado activo debe ser verdadero o falso.',
            ]);

            foreach (['name', 'lastname', 'phone', 'email', 'password', 'active', 'role_id'] as $field) {
                if (array_key_exists($field, $data)) {
                    $user->{$field} = $data[$field];
                }
            }

            $user->save();
            $user->refresh()->load('role:id,name,description');
        } catch (ValidationException $exception) {
            return response()->json([
                'error' => 'No se pudo actualizar el usuario.',
                'errors' => $exception->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'message' => 'Usuario actualizado correctamente.',
            'data' => (new UserResource($user))->resolve($request),
        ], Response::HTTP_OK);
    }

    public function destroy(User $user): JsonResponse
    {
        $user->tokens()->delete();
        $user->delete();

        return response()->json([
            'message' => 'Usuario eliminado correctamente.',
        ], Response::HTTP_OK);
    }
}
