<?php

namespace App\Http\Controllers;

use App\Http\Resources\TipoFormacionResource;
use App\Models\TipoFormacion;
use Illuminate\Http\Request;

class TipoFormacionController extends Controller
{
    public function index(Request $request)
    {
        $query = TipoFormacion::query();

        if ($request->filled('activo')) {
            $query->where('activo', $request->activo);
        }

        return TipoFormacionResource::collection($query->orderBy('nombre')->get());
    }

    public function show(TipoFormacion $tipoFormacion)
    {
        return $this->success(new TipoFormacionResource($tipoFormacion), 'Tipo de formación obtenido');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre' => ['required', 'string', 'max:255', 'unique:tipos_formacion,nombre'],
            'descripcion' => ['nullable', 'string'],
            'activo' => ['boolean'],
        ]);

        $tipo = TipoFormacion::create($request->only(['nombre', 'descripcion', 'activo']));

        return $this->success(new TipoFormacionResource($tipo), 'Tipo de formación creado', 201);
    }

    public function update(Request $request, TipoFormacion $tipoFormacion)
    {
        $request->validate([
            'nombre' => ['required', 'string', 'max:255', 'unique:tipos_formacion,nombre,' . $tipoFormacion->id],
            'descripcion' => ['nullable', 'string'],
            'activo' => ['boolean'],
        ]);

        $tipoFormacion->update($request->only(['nombre', 'descripcion', 'activo']));

        return $this->success(new TipoFormacionResource($tipoFormacion), 'Tipo de formación actualizado');
    }

    public function destroy(TipoFormacion $tipoFormacion)
    {
        $tipoFormacion->delete();

        return $this->success(null, 'Tipo de formación eliminado');
    }
}
