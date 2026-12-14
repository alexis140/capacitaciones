<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterRequest;
use App\Http\Requests\UserUpdateRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UsuarioController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query();

        if ($request->filled('rol')) {
            $query->where('rol', $request->rol);
        }

        if ($request->filled('activo')) {
            $query->where('activo', $request->activo);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $perPage = $request->input('per_page', 15);
        $usuarios = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return UserResource::collection($usuarios);
    }

    public function show(User $user)
    {
        return $this->success(new UserResource($user), 'Usuario obtenido');
    }

    public function store(RegisterRequest $request)
    {
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'rol' => $request->rol ?? 'usuario',
            'activo' => $request->activo ?? true,
        ]);

        \App\Models\Colaborador::where('correo',$user->email)->whereNull('usuario_id')->update(['usuario_id'=>$user->id]);
        return $this->success(new UserResource($user), 'Usuario creado exitosamente', 201);
    }

    public function update(UserUpdateRequest $request, User $user)
    {
        $validated = $request->validated();
        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        \Illuminate\Support\Facades\DB::transaction(function() use ($user,$validated) {
            $user->update($validated);
            $user->colaborador()->update(['correo'=>$user->email,'activo'=>$user->activo,'estado'=>$user->activo?'activo':'inactivo']);
            if (!$user->activo) $user->tokens()->delete();
        });

        return $this->success(new UserResource($user), 'Usuario actualizado');
    }

    public function destroy(User $user)
    {
        if ($user->isAdmin()) {
            return $this->error('No se puede eliminar al administrador', 403);
        }

        $user->update(['activo' => false]);
        $user->colaborador()->update(['activo'=>false,'estado'=>'inactivo']);
        $user->tokens()->delete();

        return $this->success(null, 'Usuario desactivado');
    }

    public function activate(User $user)
    {
        $user->update(['activo' => true]);
        $user->colaborador()->update(['activo'=>true,'estado'=>'activo']);

        return $this->success(new UserResource($user), 'Usuario activado');
    }

    public function resetPassword(Request $request, User $user)
    {
        $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->update(['password' => Hash::make($request->password)]);

        return $this->success(null, 'Contraseña restablecida');
    }

    public function changeRol(Request $request, User $user)
    {
        $request->validate([
            'rol' => ['required', 'string', Rule::in(['admin', 'usuario'])],
        ]);

        $user->update(['rol' => $request->rol]);

        return $this->success(new UserResource($user), 'Rol actualizado');
    }
}
