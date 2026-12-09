<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['sometimes', 'string', 'max:100'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (
            ! $user
            || ! Hash::check($data['password'], $user->password)
            || ! $user->active
        ) {
            return response()->json([
                'message' => 'Credenciales inválidas o cuenta inactiva.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        $user->last_login_at = now();
        $user->save();

        $token = $user
            ->createToken($data['device_name'] ?? 'CandyLine API')
            ->plainTextToken;

        return response()->json([
            'message' => 'Inicio de sesión exitoso.',
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => (new UserResource($user->load('role')))->resolve($request),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Sesión cerrada correctamente.',
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->loadMissing('role');

        return response()->json(
            (new UserResource($user))->resolve($request)
        );
    }
}