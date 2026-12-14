<?php

namespace App\Http\Controllers;

use App\Http\Resources\CategoriaResource;
use App\Models\Categoria;
use Illuminate\Http\Request;

class CategoriaController extends Controller
{
    public function index(Request $request)
    {
        $query = Categoria::query();

        if ($request->filled('activo')) {
            $query->where('activo', $request->activo);
        }

        if ($request->filled('search')) {
            $query->where('nombre', 'like', "%{$request->search}%");
        }

        return CategoriaResource::collection($query->orderBy('nombre')->get());
    }

    public function show(Categoria $categoria)
    {
        return $this->success(new CategoriaResource($categoria), 'Categoría obtenida');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre' => ['required', 'string', 'max:255', 'unique:categorias,nombre'],
            'descripcion' => ['nullable', 'string'],
            'activo' => ['boolean'],
        ]);

        $categoria = Categoria::create($request->only(['nombre', 'descripcion', 'activo']));

        return $this->success(new CategoriaResource($categoria), 'Categoría creada', 201);
    }

    public function update(Request $request, Categoria $categoria)
    {
        $request->validate([
            'nombre' => ['required', 'string', 'max:255', 'unique:categorias,nombre,' . $categoria->id],
            'descripcion' => ['nullable', 'string'],
            'activo' => ['boolean'],
        ]);

        $categoria->update($request->only(['nombre', 'descripcion', 'activo']));

        return $this->success(new CategoriaResource($categoria), 'Categoría actualizada');
    }

    public function destroy(Categoria $categoria)
    {
        $categoria->delete();

        return $this->success(null, 'Categoría eliminada');
    }
}
