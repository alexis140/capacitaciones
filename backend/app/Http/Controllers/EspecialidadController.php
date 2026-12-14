<?php

namespace App\Http\Controllers;

use App\Http\Resources\EspecialidadResource;
use App\Models\Especialidad;
use Illuminate\Http\Request;

class EspecialidadController extends Controller
{
    public function index(Request $request)
    {
        $query = Especialidad::query();

        if ($request->filled('activo')) {
            $query->where('activo', $request->activo);
        }

        return EspecialidadResource::collection($query->orderBy('nombre')->get());
    }

    public function show(Especialidad $especialidad)
    {
        return $this->success(new EspecialidadResource($especialidad), 'Especialidad obtenida');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre' => ['required', 'string', 'max:255', 'unique:especialidades,nombre'],
            'descripcion' => ['nullable', 'string'],
            'activo' => ['boolean'],
        ]);

        $esp = Especialidad::create($request->only(['nombre', 'descripcion', 'activo']));

        return $this->success(new EspecialidadResource($esp), 'Especialidad creada', 201);
    }

    public function update(Request $request, Especialidad $especialidad)
    {
        $request->validate([
            'nombre' => ['required', 'string', 'max:255', 'unique:especialidades,nombre,' . $especialidad->id],
            'descripcion' => ['nullable', 'string'],
            'activo' => ['boolean'],
        ]);

        $especialidad->update($request->only(['nombre', 'descripcion', 'activo']));

        return $this->success(new EspecialidadResource($especialidad), 'Especialidad actualizada');
    }

    public function destroy(Especialidad $especialidad)
    {
        $especialidad->delete();

        return $this->success(null, 'Especialidad eliminada');
    }
}
