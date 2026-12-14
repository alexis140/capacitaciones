<?php

namespace App\Http\Controllers;

use App\Models\Capacitacion;
use App\Models\Colaborador;
use App\Models\Diploma;
use App\Models\Inscripcion;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        if (!$request->user()->isAdmin()) {
            $inscripciones = Inscripcion::query()
                ->whereHas('colaborador', fn ($q) => $q->where('usuario_id', $request->user()->id)->where('activo', true))
                ->whereHas('capacitacion', fn ($q) => $q->where('activo', true))
                ->with('capacitacion.categoria')
                ->withCount([
                    'diplomas' => fn ($query) => $query->whereNotIn('archivo', ['', 'diplomas/placeholder.pdf']),
                    'evidencias' => fn ($query) => $query->whereNotIn('archivo', ['', 'evidencias/placeholder.pdf']),
                ])
                ->orderByDesc('created_at')->get();

            return $this->success([
                'anio' => now()->year,
                'personal' => true,
                'resumen' => [
                    'inscripciones' => $inscripciones->count(),
                    'en_espera' => $inscripciones->where('estado', 'pendiente')->count(),
                    'en_proceso' => $inscripciones->where('estado', 'asistiendo')->count(),
                    'completadas' => $inscripciones->where('estado', 'completado')->count(),
                    'horas' => $inscripciones->where('estado', '!=', 'cancelado')->sum('horas'),
                ],
                'mis_capacitaciones' => $inscripciones->map(fn ($i) => [
                    'id' => $i->id, 'nombre' => $i->capacitacion->nombre,
                    'categoria' => $i->capacitacion->categoria?->nombre,
                    'fecha_inicio' => $i->capacitacion->fecha_inicio?->format('Y-m-d'),
                    'fecha_fin_programada' => $i->capacitacion->fecha_fin?->format('Y-m-d'),
                    'fecha_finalizacion' => $i->fecha_finalizacion?->format('Y-m-d'),
                    'horas' => $i->horas, 'horas_programadas' => $i->capacitacion->horas,
                    'estado' => $i->estado, 'diplomas' => $i->diplomas_count, 'evidencias' => $i->evidencias_count,
                ]),
            ]);
        }

        $year = now()->year;
        $capacitaciones = Capacitacion::query()
            ->where('activo', true)
            ->duranteAnio($year);
        $estados = Capacitacion::estados();
        $resumenEstados = (clone $capacitaciones)
            ->selectRaw('estado, COUNT(*) as total, SUM(horas) as horas')
            ->groupBy('estado')
            ->get();
        $conteoEstados = $resumenEstados->pluck('total', 'estado');

        $inscripcionesPorEstado = Inscripcion::query()
            ->selectRaw('estado, COUNT(DISTINCT colaborador_id) as total')->whereHas('colaborador',fn($q)=>$q->where('activo',true))
            ->whereHas('capacitacion', fn ($query) => $query->where('activo', true)->duranteAnio($year))
            ->groupBy('estado')
            ->pluck('total', 'estado');

        $colaboradoresInscritos = Inscripcion::query()->where('estado','!=','cancelado')->whereHas('colaborador',fn($q)=>$q->where('activo',true))
            ->whereHas('capacitacion', fn ($query) => $query->where('activo', true)->duranteAnio($year))
            ->distinct('colaborador_id')
            ->count('colaborador_id');
        $horasPorArea = [];
        $colaboradores = Colaborador::query()
            ->where('activo', true)
            ->select(['id', 'area_id', 'area'])
            ->with('area:id,nombre')
            ->withSum([
                'inscripciones as horas_del_anio' => fn ($query) => $query->whereHas(
                    'capacitacion',
                    fn ($capacitacion) => $capacitacion->where('activo', true)->duranteAnio($year),
                ),
            ], 'horas')
            ->get();
        $totalColaboradores = $colaboradores->count();

        foreach ($colaboradores as $colaborador) {
            $area = $colaborador->getRelation('area')?->nombre
                ?? $colaborador->getAttribute('area')
                ?? 'Sin área asignada';
            $horas = (int) $colaborador->horas_del_anio;
            $horasPorArea[$area] = ($horasPorArea[$area] ?? 0) + $horas;
        }

        arsort($horasPorArea);
        $horasPorArea = collect($horasPorArea)
            ->take(5)
            ->map(fn ($horas, $area) => ['area' => $area, 'horas' => $horas])
            ->values();

        $recientes = (clone $capacitaciones)
            ->with(['categoria'])
            ->withCount('inscripciones')
            ->orderByDesc('fecha_inicio')
            ->limit(5)
            ->get();

        $proximas = (clone $capacitaciones)
            ->with(['categoria'])
            ->withCount('inscripciones')
            ->whereDate('fecha_inicio', '>=', now()->toDateString())
            ->orderBy('fecha_inicio')
            ->limit(5)
            ->get();

        $dashboard = [
            'anio' => $year,
            'estadisticas' => [
                'total_colaboradores' => $totalColaboradores,
                'total_capacitaciones' => (int) $resumenEstados->sum('total'),
                'capacitaciones_faltantes' => (int) $conteoEstados->get('faltante', 0),
                'capacitaciones_espera' => (int) $conteoEstados->get('en_espera', 0),
                'capacitaciones_proceso' => (int) $conteoEstados->get('en_proceso', 0),
                'capacitaciones_completas' => (int) $conteoEstados->get('completo', 0),
                'total_horas' => (int) $resumenEstados->sum('horas'),
                'diplomas_registrados' => Diploma::query()->whereYear('fecha_recepcion', $year)->count(),
                'colaboradores_sin_inscripcion' => max(0, $totalColaboradores - $colaboradoresInscritos),
            ],
            'capacitaciones_por_estado' => collect($estados)
                ->mapWithKeys(fn ($estado) => [$estado => (int) $conteoEstados->get($estado, 0)]),
            'colaboradores_por_estado' => [
                'completado' => (int) $inscripcionesPorEstado->get('completado', 0),
                'asistiendo' => (int) $inscripcionesPorEstado->get('asistiendo', 0),
                'pendiente' => (int) $inscripcionesPorEstado->get('pendiente', 0),
                'sin_inscripcion' => max(0, $totalColaboradores - $colaboradoresInscritos),
            ],
            'horas_por_area' => $horasPorArea,
            'capacitaciones_recientes' => $recientes,
            'proximas_capacitaciones' => $proximas,
        ];

        if (!$request->user()?->isAdmin()) {
            unset(
                $dashboard['estadisticas']['total_colaboradores'],
                $dashboard['estadisticas']['colaboradores_sin_inscripcion'],
                $dashboard['estadisticas']['diplomas_registrados'],
                $dashboard['colaboradores_por_estado'],
            );
        }

        return $this->success($dashboard);
    }
}
