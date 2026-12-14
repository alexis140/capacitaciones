<?php

namespace App\Http\Controllers;

use App\Http\Requests\InscripcionRequest;
use App\Http\Resources\InscripcionResource;
use App\Models\Inscripcion;
use App\Models\Capacitacion;
use App\Models\Colaborador;
use App\Models\Asistencia;
use App\Models\Notificacion;
use Illuminate\Http\Request;

class InscripcionController extends Controller
{
    public function index(Request $request)
    {
        $query = Inscripcion::with(['capacitacion', 'colaborador'])->withCount(['diplomas', 'evidencias']);

        if ($request->filled('capacitacion_id')) {
            $query->where('capacitacion_id', $request->capacitacion_id);
        }

        if ($request->filled('colaborador_id')) {
            $query->where('colaborador_id', $request->colaborador_id);
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($query) use ($search) {
                $query->whereHas('colaborador', function ($q) use ($search) {
                    $q->where('nombre', 'like', "%{$search}%")
                      ->orWhere('apellidos', 'like', "%{$search}%")
                      ->orWhere('correo', 'like', "%{$search}%");
                })->orWhereHas('capacitacion', function ($q) use ($search) {
                    $q->where('nombre', 'like', "%{$search}%");
                });
            });
        }

        $perPage = $request->input('per_page', 15);
        $inscripciones = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return InscripcionResource::collection($inscripciones);
    }

    public function show(Inscripcion $inscripcion)
    {
        $inscripcion->load(['capacitacion', 'colaborador', 'asistencias']);

        return $this->success($inscripcion);
    }

    public function store(InscripcionRequest $request)
    {
        $existe = Inscripcion::where('capacitacion_id', $request->capacitacion_id)
            ->where('colaborador_id', $request->colaborador_id)
            ->exists();

        if ($existe) {
            return $this->error('El colaborador ya está inscrito en esta capacitación', 409);
        }

        return \Illuminate\Support\Facades\DB::transaction(function () use ($request) {
        abort_unless(Colaborador::activo()->whereKey($request->colaborador_id)->exists() && Capacitacion::where('activo',true)->whereKey($request->capacitacion_id)->exists(),422,'Selecciona un colaborador y capacitacion activos.');
        $data = $request->validated();
        $data['estado'] = 'pendiente';
        $inscripcion = Inscripcion::create($data);
        $inscripcion->load(['capacitacion', 'colaborador']);

        $capacitacion = $inscripcion->capacitacion;

        Notificacion::crear(
            'Inscripción registrada',
            "Se inscribió a {$inscripcion->colaborador->nombre_completo} en {$capacitacion->nombre}",
            'capacitacion_proxima',
            '/',
            $inscripcion,
            $inscripcion->colaborador->usuario_id
        );

        return $this->success($inscripcion, 'Inscripción creada exitosamente', 201);
        });
    }

    public function update(InscripcionRequest $request, Inscripcion $inscripcion)
    {
        $data = $request->validated();
        $duplicada = Inscripcion::query()
            ->where('capacitacion_id', $data['capacitacion_id'])
            ->where('colaborador_id', $data['colaborador_id'])
            ->where('id', '<>', $inscripcion->id)
            ->exists();

        if ($duplicada) {
            return $this->error('El colaborador ya está inscrito en esta capacitación', 409);
        }

        if ((int) $inscripcion->capacitacion_id !== (int) $data['capacitacion_id']
            || (int) $inscripcion->colaborador_id !== (int) $data['colaborador_id']) {
            $data['estado'] = 'pendiente';
        }
        $inscripcion->update($data);
        $inscripcion->load(['capacitacion', 'colaborador']);

        return $this->success($inscripcion, 'Inscripción actualizada');
    }

    public function destroy(Inscripcion $inscripcion)
    {
        $inscripcion->delete();

        return $this->success(null, 'Inscripción eliminada');
    }

    public function registrarAsistencia(Request $request, Inscripcion $inscripcion)
    {
        $yearStart = now()->startOfYear()->toDateString();
        $nextYearStart = now()->addYear()->startOfYear()->toDateString();

        $request->validate([
            'fecha' => ['required', 'date_format:Y-m-d', "after_or_equal:$yearStart", "before:$nextYearStart"],
            'horas' => ['required', 'integer', 'min:0'],
            'estado' => ['required', 'in:presente,ausente,justificado'],
            'observaciones' => ['nullable', 'string'],
        ]);

        return \Illuminate\Support\Facades\DB::transaction(function () use ($request, $inscripcion) {
        $asistencia = Asistencia::where('inscripcion_id', $inscripcion->id)
            ->whereDate('fecha', $request->fecha)->first() ?? new Asistencia([
                'inscripcion_id' => $inscripcion->id, 'fecha' => $request->fecha,
            ]);
        $asistencia->fill([
                'colaborador_id' => $inscripcion->colaborador_id,
                'horas' => $request->horas,
                'estado' => $request->estado,
                'observaciones' => $request->observaciones,
            ])->save();

        $totalHoras = $inscripcion->asistencias()->where('estado', 'presente')->sum('horas');
        $inscripcion->update(['horas' => $totalHoras]);

        return $this->success($inscripcion->load('asistencias'), 'Asistencia registrada');
        });
    }

    public function historial(Request $request, Capacitacion $capacitacion)
    {
        $historial = $capacitacion->inscripciones()
            ->with('colaborador')
            ->orderBy('created_at', 'desc')
            ->get();

        return $this->success($historial);
    }
}
