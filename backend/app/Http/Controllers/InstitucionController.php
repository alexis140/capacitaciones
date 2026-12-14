<?php

namespace App\Http\Controllers;

use App\Http\Resources\InstitucionResource;
use App\Models\Institucion;
use Illuminate\Http\Request;

class InstitucionController extends Controller
{
    public function index(Request $request)
    {
        $query = Institucion::query();

        if ($request->filled('activo')) {
            $query->where('activo', $request->activo);
        }

        return InstitucionResource::collection($query->orderBy('nombre')->get());
    }

    public function show(Institucion $institucion)
    {
        return $this->success(new InstitucionResource($institucion), 'Institución obtenida');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:50'],
            'direccion' => ['nullable', 'string'],
            'activo' => ['boolean'],
        ]);

        $institucion = Institucion::create($request->only(['nombre', 'email', 'telefono', 'direccion', 'activo']));

        return $this->success(new InstitucionResource($institucion), 'Institución creada', 201);
    }

    public function update(Request $request, Institucion $institucion)
    {
        $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:50'],
            'direccion' => ['nullable', 'string'],
            'activo' => ['boolean'],
        ]);

        $institucion->update($request->only(['nombre', 'email', 'telefono', 'direccion', 'activo']));

        return $this->success(new InstitucionResource($institucion), 'Institución actualizada');
    }

    public function destroy(Institucion $institucion)
    {
        if ($institucion->capacitaciones()->withTrashed()->exists()) {
            return $this->error('La institución tiene capacitaciones asociadas. Puedes editarla y desactivar su disponibilidad.', 409);
        }

        $institucion->delete();

        return $this->success(null, 'Institución eliminada');
    }
}
