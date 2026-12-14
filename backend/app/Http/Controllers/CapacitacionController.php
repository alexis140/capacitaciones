<?php

namespace App\Http\Controllers;

use App\Http\Requests\CapacitacionRequest;
use App\Http\Resources\CapacitacionResource;
use App\Models\Capacitacion;
use Illuminate\Http\Request;

class CapacitacionController extends Controller
{
    public function index(Request $request)
    {
        $query = Capacitacion::with(['categoria', 'tipoFormacion', 'especialidad', 'instructor', 'institucion']);

        if (!$request->user()?->isAdmin()) {
            $query->where('activo', true);
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }

        if ($request->filled('categoria_id')) {
            $query->where('categoria_id', $request->categoria_id);
        }

        if ($request->filled('tipo_formacion_id')) {
            $query->where('tipo_formacion_id', $request->tipo_formacion_id);
        }

        if ($request->filled('fecha_desde')) {
            $query->where('fecha_inicio', '>=', $request->fecha_desde);
        }

        if ($request->filled('fecha_hasta')) {
            $query->where('fecha_inicio', '<=', $request->fecha_hasta);
        }

        if ($request->filled('activo') && $request->input('activo') !== 'todos') {
            $query->where('activo', $request->boolean('activo'));
        } elseif (!$request->filled('activo')) {
            $query->where('activo', true);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                  ->orWhere('descripcion', 'like', "%{$search}%")
                  ->orWhere('lugar', 'like', "%{$search}%");
            });
        }

        $perPage = $request->input('per_page', 15);
        $capacitaciones = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return CapacitacionResource::collection($capacitaciones);
    }

    public function show(Request $request, Capacitacion $capacitacion)
    {
        if (!$request->user()?->isAdmin() && !$capacitacion->activo) {
            return $this->error('Capacitación no encontrada', 404);
        }

        $capacitacion->refresh()->load(['categoria', 'tipoFormacion', 'especialidad', 'instructor', 'institucion']);

        return $this->success(new CapacitacionResource($capacitacion), 'Capacitación obtenida');
    }

    public function store(CapacitacionRequest $request)
    {
        $capacitacion = Capacitacion::create($request->validated());

        return $this->success(new CapacitacionResource($capacitacion), 'Capacitación creada exitosamente', 201);
    }

    public function update(CapacitacionRequest $request, Capacitacion $capacitacion)
    {
        $capacitacion->update($request->validated());
        $capacitacion->load(['categoria', 'tipoFormacion', 'especialidad', 'instructor', 'institucion']);

        return $this->success(new CapacitacionResource($capacitacion), 'Capacitación actualizada');
    }

    public function destroy(Capacitacion $capacitacion)
    {
        $capacitacion->update(['activo' => false]);

        return $this->success(null, 'Capacitación desactivada');
    }

    public function activate(Capacitacion $capacitacion)
    {
        $capacitacion->update(['activo' => true]);

        return $this->success(new CapacitacionResource($capacitacion), 'Capacitación activada');
    }

    public function estados()
    {
        return $this->success([
            'estados' => Capacitacion::estados(),
        ]);
    }
}
