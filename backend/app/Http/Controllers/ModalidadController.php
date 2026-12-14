<?php

namespace App\Http\Controllers;

use App\Http\Resources\ModalidadResource;
use App\Models\Modalidad;
use Illuminate\Http\Request;

class ModalidadController extends Controller
{
    public function index(Request $request)
    {
        return ModalidadResource::collection(Modalidad::orderBy('nombre')->get());
    }

    public function show(Modalidad $modalidad)
    {
        return $this->success(new ModalidadResource($modalidad), 'Modalidad obtenida');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre' => ['required', 'string', 'max:255', 'unique:modalidades,nombre'],
            'descripcion' => ['nullable', 'string'],
            'activo' => ['boolean'],
        ]);

        $modalidad = Modalidad::create($request->only(['nombre', 'descripcion', 'activo']));

        return $this->success(new ModalidadResource($modalidad), 'Modalidad creada', 201);
    }

    public function update(Request $request, Modalidad $modalidad)
    {
        $request->validate([
            'nombre' => ['required', 'string', 'max:255', 'unique:modalidades,nombre,' . $modalidad->id],
            'descripcion' => ['nullable', 'string'],
            'activo' => ['boolean'],
        ]);

        $modalidad->update($request->only(['nombre', 'descripcion', 'activo']));

        return $this->success(new ModalidadResource($modalidad), 'Modalidad actualizada');
    }

    public function destroy(Modalidad $modalidad)
    {
        $modalidad->delete();

        return $this->success(null, 'Modalidad eliminada');
    }
}
