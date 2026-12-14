<?php

namespace App\Http\Controllers;

use App\Models\Capacitacion;
use App\Models\Colaborador;
use App\Models\Inscripcion;
use App\Models\Diploma;
use App\Models\Evidencia;
use App\Models\Categoria;
use App\Models\TipoFormacion;
use App\Models\Instructor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\ReporteExportService;

class ReporteController extends Controller
{
    public function index(Request $request)
    {
        return $this->success([
            'reportes_disponibles' => [
                'general' => 'Reporte General',
                'colaborador' => 'Reporte por Colaborador',
                'categoria' => 'Reporte por Categoría',
                'instructor' => 'Reporte por facilitador',
                'tipo_formacion' => 'Reporte por Tipo de Formación',
                'horas' => 'Reporte de Horas',
                'diplomas' => 'Reporte de Diplomas',
                'faltantes' => 'Capacitaciones Faltantes',
                'en_proceso' => 'Capacitaciones en Proceso',
                'completas' => 'Capacitaciones Completas',
            ],
        ]);
    }

    public function colaboradores(Request $request)
    {
        return $this->success(Colaborador::query()
            ->when($request->boolean('activos'), fn ($query) => $query->where('activo', true))
            ->orderBy('apellidos')->orderBy('nombre')
            ->get(['id', 'nombre', 'apellidos']));
    }

    public function general(Request $request)
    {
        $fechaDesde = $request->fecha_desde;
        $fechaHasta = $request->fecha_hasta;

        $queryCap = Capacitacion::query();
        if ($fechaDesde) $queryCap->where('fecha_inicio', '>=', $fechaDesde);
        if ($fechaHasta) $queryCap->where('fecha_inicio', '<=', $fechaHasta);

        $queryInscripciones = Inscripcion::query()
            ->when($fechaDesde, fn ($q) => $q->whereDate('fecha', '>=', $fechaDesde))
            ->when($fechaHasta, fn ($q) => $q->whereDate('fecha', '<=', $fechaHasta));
        $queryDiplomas = Diploma::query()
            ->when($fechaDesde, fn ($q) => $q->whereDate('fecha_recepcion', '>=', $fechaDesde))
            ->when($fechaHasta, fn ($q) => $q->whereDate('fecha_recepcion', '<=', $fechaHasta));
        $queryEvidencias = Evidencia::query()
            ->when($fechaDesde, fn ($q) => $q->whereDate('fecha_subida', '>=', $fechaDesde))
            ->when($fechaHasta, fn ($q) => $q->whereDate('fecha_subida', '<=', $fechaHasta));

        $totalColaboradores = Colaborador::count();
        $capacitaciones = $queryCap->selectRaw('COUNT(*) AS total, COALESCE(SUM(horas), 0) AS horas')->first();
        $inscripciones = $queryInscripciones->selectRaw('COUNT(*) AS total, COALESCE(SUM(horas), 0) AS horas')->first();
        $totalCapacitaciones = (int) $capacitaciones->total;
        $totalInscritos = (int) $inscripciones->total;
        $totalHoras = (int) $capacitaciones->horas;
        $horasInscritas = (int) $inscripciones->horas;
        $totalDiplomas = (clone $queryDiplomas)->count();
        $totalEvidencias = (clone $queryEvidencias)->count();

        $porEstado = Capacitacion::selectRaw('estado, count(*) as total, sum(horas) as horas')
            ->when($fechaDesde, fn ($q) => $q->whereDate('fecha_inicio', '>=', $fechaDesde))
            ->when($fechaHasta, fn ($q) => $q->whereDate('fecha_inicio', '<=', $fechaHasta))
            ->groupBy('estado')
            ->get();

        $porCategoria = Capacitacion::join('categorias', 'capacitaciones.categoria_id', '=', 'categorias.id')
            ->selectRaw('categorias.nombre as categoria, count(*) as total, sum(capacitaciones.horas) as horas')
            ->when($fechaDesde, fn($q) => $q->where('capacitaciones.fecha_inicio', '>=', $fechaDesde))
            ->when($fechaHasta, fn($q) => $q->where('capacitaciones.fecha_inicio', '<=', $fechaHasta))
            ->groupBy('categorias.id', 'categorias.nombre')
            ->get();

        $porTipoFormacion = Capacitacion::join('tipos_formacion', 'capacitaciones.tipo_formacion_id', '=', 'tipos_formacion.id')
            ->selectRaw('tipos_formacion.nombre as tipo, count(*) as total, sum(capacitaciones.horas) as horas')
            ->when($fechaDesde, fn($q) => $q->where('capacitaciones.fecha_inicio', '>=', $fechaDesde))
            ->when($fechaHasta, fn($q) => $q->where('capacitaciones.fecha_inicio', '<=', $fechaHasta))
            ->groupBy('tipos_formacion.id', 'tipos_formacion.nombre')
            ->get();

        return $this->success([
            'total_colaboradores' => $totalColaboradores,
            'total_capacitaciones' => $totalCapacitaciones,
            'total_inscritos' => $totalInscritos,
            'total_horas' => $totalHoras,
            'horas_inscritas' => $horasInscritas,
            'total_diplomas' => $totalDiplomas,
            'total_evidencias' => $totalEvidencias,
            'por_estado' => $porEstado,
            'por_categoria' => $porCategoria,
            'por_tipo_formacion' => $porTipoFormacion,
        ]);
    }

    public function porColaborador(Request $request, ?Colaborador $colaborador = null)
    {
        $colaboradorId = $colaborador ? $colaborador->id : $request->input('colaborador_id');

        if (!$colaborador) {
            $colaborador = Colaborador::find($colaboradorId);
        }

        if (!$colaborador) {
            return $this->error('Colaborador no encontrado', 404);
        }

        $inscripciones = Inscripcion::where('colaborador_id', $colaborador->id)
            ->when($request->fecha_desde, fn ($q) => $q->whereDate('fecha', '>=', $request->fecha_desde))
            ->when($request->fecha_hasta, fn ($q) => $q->whereDate('fecha', '<=', $request->fecha_hasta))
            ->with(['capacitacion.categoria', 'capacitacion.instructor'])
            ->get();

        $totalHoras = $inscripciones->sum('horas');

        $porCategoria = $inscripciones->groupBy('capacitacion.categoria.nombre')
            ->map(function ($group) {
                return [
                    'categoria' => $group->first()->capacitacion->categoria->nombre ?? 'Sin categoría',
                    'horas' => $group->sum('horas'),
                    'capacitaciones' => $group->count(),
                ];
            })->values();

        $porTipoFormacion = $inscripciones->groupBy('capacitacion.tipo_formacion.nombre')
            ->map(function ($group) {
                return [
                    'tipo' => $group->first()->capacitacion->tipoFormacion->nombre ?? 'Sin tipo',
                    'horas' => $group->sum('horas'),
                    'capacitaciones' => $group->count(),
                ];
            })->values();

        return $this->success([
            'colaborador' => $colaborador,
            'total_horas' => $totalHoras,
            'total_capacitaciones' => $inscripciones->count(),
            'capacitaciones' => $inscripciones,
            'horas_por_categoria' => $porCategoria,
            'horas_por_tipo_formacion' => $porTipoFormacion,
        ]);
    }

    public function porCategoria(Request $request)
    {
        $categorias = Categoria::with(['capacitaciones' => fn ($query) => $query
                ->when($request->fecha_desde, fn ($q) => $q->whereDate('fecha_inicio', '>=', $request->fecha_desde))
                ->when($request->fecha_hasta, fn ($q) => $q->whereDate('fecha_inicio', '<=', $request->fecha_hasta))])
            ->get()
            ->map(function ($categoria) {
                return [
                    'id' => $categoria->id,
                    'nombre' => $categoria->nombre,
                    'total_capacitaciones' => $categoria->capacitaciones->count(),
                    'total_horas' => $categoria->capacitaciones->sum('horas'),
                    'capacitaciones_por_estado' => $categoria->capacitaciones->groupBy('estado')->map(fn($g) => $g->count()),
                ];
            });

        return $this->success($categorias);
    }

    public function porInstructor(Request $request)
    {
        $filtroFechas = fn ($query) => $query
            ->when($request->fecha_desde, fn ($q) => $q->whereDate('fecha_inicio', '>=', $request->fecha_desde))
            ->when($request->fecha_hasta, fn ($q) => $q->whereDate('fecha_inicio', '<=', $request->fecha_hasta));
        $instructores = Instructor::withCount(['capacitaciones' => $filtroFechas])
            ->withSum(['capacitaciones as total_horas' => $filtroFechas], 'horas')
            ->orderBy('capacitaciones_count', 'desc')
            ->get();

        return $this->success($instructores);
    }

    public function porTipoFormacion(Request $request)
    {
        $filtroFechas = fn ($query) => $query
            ->when($request->fecha_desde, fn ($q) => $q->whereDate('fecha_inicio', '>=', $request->fecha_desde))
            ->when($request->fecha_hasta, fn ($q) => $q->whereDate('fecha_inicio', '<=', $request->fecha_hasta));
        $tipos = TipoFormacion::withCount(['capacitaciones' => $filtroFechas])
            ->withSum(['capacitaciones as total_horas' => $filtroFechas], 'horas')
            ->get();

        return $this->success($tipos);
    }

    public function horas(Request $request)
    {
        $fechaDesde = $request->fecha_desde;
        $fechaHasta = $request->fecha_hasta;

        $porColaborador = Colaborador::leftJoin('inscripciones', 'colaboradores.id', '=', 'inscripciones.colaborador_id')
            ->selectRaw('colaboradores.nombre, colaboradores.apellidos, sum(inscripciones.horas) as total_horas, count(inscripciones.id) as total_capacitaciones')
            ->when($fechaDesde, fn($q) => $q->where('inscripciones.fecha', '>=', $fechaDesde))
            ->when($fechaHasta, fn($q) => $q->where('inscripciones.fecha', '<=', $fechaHasta))
            ->where('colaboradores.activo', true)
            ->groupBy('colaboradores.id', 'colaboradores.nombre', 'colaboradores.apellidos')
            ->orderByDesc('total_horas')
            ->get();

        $porCategoria = Capacitacion::join('categorias', 'capacitaciones.categoria_id', '=', 'categorias.id')
            ->selectRaw('categorias.nombre as categoria, sum(capacitaciones.horas) as total_horas, count(capacitaciones.id) as total_capacitaciones')
            ->when($fechaDesde, fn($q) => $q->where('capacitaciones.fecha_inicio', '>=', $fechaDesde))
            ->when($fechaHasta, fn($q) => $q->where('capacitaciones.fecha_inicio', '<=', $fechaHasta))
            ->where('capacitaciones.activo', true)
            ->groupBy('categorias.id', 'categorias.nombre')
            ->orderByDesc('total_horas')
            ->get();

        $porTipoFormacion = Capacitacion::join('tipos_formacion', 'capacitaciones.tipo_formacion_id', '=', 'tipos_formacion.id')
            ->selectRaw('tipos_formacion.nombre as tipo, sum(capacitaciones.horas) as total_horas, count(capacitaciones.id) as total_capacitaciones')
            ->when($fechaDesde, fn($q) => $q->where('capacitaciones.fecha_inicio', '>=', $fechaDesde))
            ->when($fechaHasta, fn($q) => $q->where('capacitaciones.fecha_inicio', '<=', $fechaHasta))
            ->where('capacitaciones.activo', true)
            ->groupBy('tipos_formacion.id', 'tipos_formacion.nombre')
            ->orderByDesc('total_horas')
            ->get();

        $totalHoras = Capacitacion::where('activo', true)
            ->when($fechaDesde, fn ($q) => $q->whereDate('fecha_inicio', '>=', $fechaDesde))
            ->when($fechaHasta, fn ($q) => $q->whereDate('fecha_inicio', '<=', $fechaHasta))
            ->sum('horas');

        $driver = DB::connection()->getDriverName();
        [$yearExpression, $monthExpression] = match ($driver) {
            'sqlite' => ["CAST(strftime('%Y', fecha_inicio) AS INTEGER)", "CAST(strftime('%m', fecha_inicio) AS INTEGER)"],
            'pgsql' => ['EXTRACT(YEAR FROM fecha_inicio)', 'EXTRACT(MONTH FROM fecha_inicio)'],
            default => ['YEAR(fecha_inicio)', 'MONTH(fecha_inicio)'],
        };

        $porMes = Capacitacion::selectRaw("{$yearExpression} as anio, {$monthExpression} as mes, sum(horas) as total_horas, count(*) as total_capacitaciones")
            ->when($fechaDesde, fn($q) => $q->where('fecha_inicio', '>=', $fechaDesde))
            ->when($fechaHasta, fn($q) => $q->where('fecha_inicio', '<=', $fechaHasta))
            ->where('activo', true)
            ->groupByRaw("{$yearExpression}, {$monthExpression}")
            ->orderBy('anio', 'desc')
            ->orderBy('mes', 'desc')
            ->get();

        $horasInscritas = Inscripcion::query()
            ->when($fechaDesde, fn ($q) => $q->whereDate('fecha', '>=', $fechaDesde))
            ->when($fechaHasta, fn ($q) => $q->whereDate('fecha', '<=', $fechaHasta))
            ->sum('horas');

        return $this->success([
            'total_horas' => $totalHoras,
            'horas_inscritas' => $horasInscritas,
            'por_colaborador' => $porColaborador,
            'por_categoria' => $porCategoria,
            'por_tipo_formacion' => $porTipoFormacion,
            'por_mes' => $porMes,
        ]);
    }

    public function diplomas(Request $request)
    {
        $applyDates = fn ($query) => $query
            ->when($request->fecha_desde, fn ($q) => $q->whereDate('diplomas.fecha_recepcion', '>=', $request->fecha_desde))
            ->when($request->fecha_hasta, fn ($q) => $q->whereDate('diplomas.fecha_recepcion', '<=', $request->fecha_hasta));
        $porColaborador = $applyDates(Diploma::join('colaboradores', 'diplomas.colaborador_id', '=', 'colaboradores.id'))
            ->selectRaw('colaboradores.nombre, colaboradores.apellidos, count(diplomas.id) as total_diplomas')
            ->groupBy('colaboradores.id', 'colaboradores.nombre', 'colaboradores.apellidos')
            ->orderByDesc('total_diplomas')
            ->get();

        $porTipo = $applyDates(Diploma::query())->selectRaw('tipo, count(*) as total')
            ->groupBy('tipo')
            ->get();

        $porCapacitacion = $applyDates(Diploma::join('capacitaciones', 'diplomas.capacitacion_id', '=', 'capacitaciones.id'))
            ->selectRaw('capacitaciones.nombre, count(diplomas.id) as total_diplomas')
            ->groupBy('capacitaciones.id', 'capacitaciones.nombre')
            ->get();

        return $this->success([
            'total_diplomas' => $applyDates(Diploma::query())->count(),
            'por_colaborador' => $porColaborador,
            'por_tipo' => $porTipo,
            'por_capacitacion' => $porCapacitacion,
        ]);
    }

    public function faltantes(Request $request)
    {
        $capacitaciones = Capacitacion::where('estado', 'faltante')
            ->when($request->fecha_desde, fn ($q) => $q->whereDate('fecha_inicio', '>=', $request->fecha_desde))
            ->when($request->fecha_hasta, fn ($q) => $q->whereDate('fecha_inicio', '<=', $request->fecha_hasta))
            ->with(['categoria', 'tipoFormacion', 'instructor'])
            ->orderBy('fecha_inicio')
            ->get();

        return $this->success($capacitaciones);
    }

    public function enProceso(Request $request)
    {
        $capacitaciones = Capacitacion::where('estado', 'en_proceso')
            ->when($request->fecha_desde, fn ($q) => $q->whereDate('fecha_inicio', '>=', $request->fecha_desde))
            ->when($request->fecha_hasta, fn ($q) => $q->whereDate('fecha_inicio', '<=', $request->fecha_hasta))
            ->with(['categoria', 'tipoFormacion', 'instructor'])
            ->orderBy('fecha_inicio')
            ->get();

        return $this->success($capacitaciones);
    }

    public function completas(Request $request)
    {
        $capacitaciones = Capacitacion::where('estado', 'completo')
            ->when($request->fecha_desde, fn ($q) => $q->whereDate('fecha_inicio', '>=', $request->fecha_desde))
            ->when($request->fecha_hasta, fn ($q) => $q->whereDate('fecha_inicio', '<=', $request->fecha_hasta))
            ->with(['categoria', 'tipoFormacion', 'instructor'])
            ->orderBy('fecha_fin', 'desc')
            ->get();

        return $this->success($capacitaciones);
    }

    public function exportar(Request $request, string $tipo, ReporteExportService $exports)
    {
        $validated = $request->validate(['formato' => ['required', 'in:pdf,xlsx'],'fecha_desde'=>'nullable|date','fecha_hasta'=>'nullable|date|after_or_equal:fecha_desde','colaborador_id' => [\Illuminate\Validation\Rule::requiredIf($tipo === 'colaborador'), 'nullable', 'exists:colaboradores,id']]);
        $report = $exports->make($tipo, $request);
        $content = $validated['formato'] === 'pdf' ? $exports->pdf($report) : $exports->xlsx($report, $tipo === 'general');
        $extension = $validated['formato'];
        $mime = $extension === 'pdf'
            ? 'application/pdf'
            : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
        $filename = 'reporte-'.$tipo.'-'.now()->format('Ymd-His').'.'.$extension;

        return response($content, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
