<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login(LoginRequest $request)
    {
        $credentials = $request->only('email', 'password');

        if (!Auth::attempt($credentials)) {
            return $this->error('Credenciales incorrectas', 401);
        }

        $user = $request->user();

        if (!$user->activo || (!$user->isAdmin() && !$user->colaborador()->activo()->exists())) {
            $user->tokens()->delete();
            return $this->error('Usuario inactivo. Contacte al administrador.', 403);
        }

        $token = $user->createToken('auth-token')->plainTextToken;

        return $this->success([
            'user' => new UserResource($user),
            'token' => $token,
            'redirect' => '/',
        ], 'Inicio de sesión exitoso');
    }

    public function logout(Request $request)
    {
        $user = $request->user();

        if ($user) {
            $user->currentAccessToken()?->delete();
        }

        return $this->success(null, 'Sesión cerrada exitosamente');
    }

    public function user(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return $this->error('No autenticado', 401);
        }

        return $this->success(new UserResource($user), 'Usuario autenticado');
    }
}
