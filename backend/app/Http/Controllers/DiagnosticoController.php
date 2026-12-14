<?php

namespace App\Http\Controllers;

use App\Http\Requests\DiagnosticoRequest;
use App\Http\Resources\DiagnosticoResource;
use App\Models\Diagnostico;
use App\Models\Colaborador;
use App\Models\Categoria;
use App\Models\Area;
use App\Models\Notificacion;
use Illuminate\Http\Request;

class DiagnosticoController extends Controller
{
    public function index(Request $request)
    {
        $query = Diagnostico::with(['colaborador', 'categoria']);

        if ($request->filled('prioridad')) {
            $query->where('prioridad', $request->prioridad);
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }

        if ($request->filled('categoria_id')) {
            $query->where('categoria_id', $request->categoria_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('tema', 'like', "%{$search}%")
                  ->orWhere('justificacion', 'like', "%{$search}%");
            });
        }

        $perPage = $request->input('per_page', 15);
        $diagnosticos = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return DiagnosticoResource::collection($diagnosticos);
    }

    public function show(Diagnostico $diagnostico)
    {
        $diagnostico->load(['colaborador', 'categoria']);

        return $this->success(new DiagnosticoResource($diagnostico), 'Diagnóstico obtenido');
    }

    public function store(DiagnosticoRequest $request)
    {
        $data = $request->validated();

        if (!isset($data['user_id']) && $request->user()) {
            $data['user_id'] = $request->user()->id;
        }

        $data['estado'] = $data['estado'] ?? 'registrado';

        $diagnostico = Diagnostico::create($data);
        $diagnostico->load(['colaborador', 'categoria']);

        Notificacion::crear(
            'Necesidad registrada',
            "Se registró la necesidad: {$diagnostico->tema} (Prioridad: {$diagnostico->prioridad})",
            'necesidad_registrada',
            '/diagnosticos',
            $diagnostico
        );

        return $this->success(new DiagnosticoResource($diagnostico), 'Diagnóstico creado exitosamente', 201);
    }

    public function update(DiagnosticoRequest $request, Diagnostico $diagnostico)
    {
        $diagnostico->update($request->validated());
        $diagnostico->load(['colaborador', 'categoria']);

        return $this->success(new DiagnosticoResource($diagnostico), 'Diagnóstico actualizado');
    }

    public function destroy(Diagnostico $diagnostico)
    {
        $diagnostico->delete();

        return $this->success(null, 'Diagnóstico eliminado');
    }

    public function estadisticas()
    {
        $porPrioridad = Diagnostico::selectRaw('prioridad, count(*) as total')
            ->where('estado', '!=', 'resuelta')
            ->groupBy('prioridad')
            ->pluck('total', 'prioridad');

        $porEstado = Diagnostico::selectRaw('estado, count(*) as total')
            ->groupBy('estado')
            ->pluck('total', 'estado');

        $porArea = Diagnostico::selectRaw('area, count(*) as total')
            ->groupBy('area')
            ->pluck('total', 'area');

        $porCategoria = Diagnostico::join('categorias', 'diagnosticos.categoria_id', '=', 'categorias.id')
            ->selectRaw('categorias.nombre as categoria, count(*) as total')
            ->groupBy('categorias.id', 'categorias.nombre')
            ->pluck('total', 'categoria');

        return $this->success([
            'por_prioridad' => $porPrioridad,
            'por_estado' => $porEstado,
            'por_area' => $porArea,
            'por_categoria' => $porCategoria,
        ]);
    }

    public function catalogos()
    {
        return $this->success([
            'prioridades' => Diagnostico::prioridades(),
            'estados' => Diagnostico::estados(),
            'categorias' => Categoria::where('activo', true)->get(),
            'areas' => Area::all(),
        ]);
    }
}
