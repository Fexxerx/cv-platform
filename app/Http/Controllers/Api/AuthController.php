<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Autenticación mediante JWT: login, logout y usuario actual.
 */
class AuthController extends Controller
{
    /** POST /api/login — valida credenciales y genera un JWT. */
    public function login(Request $request): JsonResponse
    {
        $credenciales = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // attempt() compara la contraseña con el hash bcrypt guardado en la BD.
        $token = auth('api')->attempt($credenciales);

        if (! $token) {
            return response()->json(['message' => 'Credenciales incorrectas.'], 401);
        }

        return $this->respuestaConToken($token);
    }

    /** POST /api/logout — invalida el token (lo agrega a la blacklist). */
    public function logout(): JsonResponse
    {
        auth('api')->logout();

        return response()->json(['message' => 'Sesión cerrada correctamente.']);
    }

    /** GET /api/me — datos del usuario autenticado y su perfil. */
    public function me(): JsonResponse
    {
        $user = auth('api')->user()->load('perfil');

        return response()->json(['data' => $user]);
    }

    private function respuestaConToken(string $token): JsonResponse
    {
        $user = auth('api')->user()->load('perfil');

        return response()->json([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60, // segundos
            'user' => $user,
        ]);
    }
}
