<?php

namespace App\Http\Controllers;

use App\Http\Resources\AreaResource;
use App\Models\Area;
use Illuminate\Http\Request;

class AreaController extends Controller
{
    public function index(Request $request)
    {
        return AreaResource::collection(Area::orderBy('nombre')->get());
    }

    public function show(Area $area)
    {
        return $this->success(new AreaResource($area), 'Área obtenida');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre' => ['required', 'string', 'max:191', 'unique:areas,nombre'],
            'descripcion' => ['nullable', 'string'],
        ]);

        $area = Area::create($request->only(['nombre', 'descripcion']));

        return $this->success(new AreaResource($area), 'Área creada', 201);
    }

    public function update(Request $request, Area $area)
    {
        $request->validate([
            'nombre' => ['required', 'string', 'max:191', 'unique:areas,nombre,' . $area->id],
            'descripcion' => ['nullable', 'string'],
        ]);

        $area->update($request->only(['nombre', 'descripcion']));

        return $this->success(new AreaResource($area), 'Área actualizada');
    }

    public function destroy(Area $area)
    {
        $area->delete();

        return $this->success(null, 'Área eliminada');
    }
}
