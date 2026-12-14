<?php

namespace App\Http\Controllers;

use App\Http\Resources\EvidenciaResource;
use App\Models\Evidencia;
use App\Models\Capacitacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EvidenciaController extends Controller
{
    public function index(Request $request)
    {
        $query = Evidencia::with(['colaborador', 'capacitacion']);

        if ($request->filled('colaborador_id')) {
            $query->where('colaborador_id', $request->colaborador_id);
        }

        if ($request->filled('capacitacion_id')) {
            $query->where('capacitacion_id', $request->capacitacion_id);
        }

        if ($request->filled('tipo')) {
            $query->where('tipo', $request->tipo);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($query) use ($search) {
                $query->where('tipo', 'like', "%{$search}%")
                    ->orWhere('descripcion', 'like', "%{$search}%")
                    ->orWhereHas('colaborador', function ($colaborador) use ($search) {
                        $colaborador->where('nombre', 'like', "%{$search}%")
                            ->orWhere('apellidos', 'like', "%{$search}%");
                    })
                    ->orWhereHas('capacitacion', fn ($capacitacion) => $capacitacion->where('nombre', 'like', "%{$search}%"));
            });
        }

        $perPage = $request->input('per_page', 15);
        $evidencias = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return EvidenciaResource::collection($evidencias);
    }

    public function show(Evidencia $evidencia)
    {
        $evidencia->load(['colaborador', 'capacitacion']);

        return $this->success(new EvidenciaResource($evidencia), 'Evidencia obtenida');
    }

    public function store(Request $request)
    {
        $request->validate([
            'inscripcion_id' => ['nullable', 'exists:inscripciones,id'],
            'colaborador_id' => ['required', 'exists:colaboradores,id'],
            'capacitacion_id' => ['required', 'exists:capacitaciones,id'],
            'archivo' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,mp4,avi,mov', 'max:10240'],
            'tipo' => ['nullable', 'string'],
            'descripcion' => ['nullable', 'string'],
            'fecha_subida' => ['nullable', 'date'],
        ]);

        $path = $request->file('archivo')->store('evidencias', 'public');

        if (!$path) {
            return $this->error('No se pudo guardar el archivo', 503);
        }

        try {
            $evidencia = \Illuminate\Support\Facades\DB::transaction(function () use ($request, $path) {
                $evidencia = Evidencia::create([
                    'inscripcion_id' => $request->inscripcion_id,
                    'colaborador_id' => $request->colaborador_id,
                    'capacitacion_id' => $request->capacitacion_id,
                    'archivo' => $path,
                    'tipo' => $request->tipo ?? 'evidencia',
                    'descripcion' => $request->descripcion,
                    'fecha_subida' => $request->fecha_subida ?? now(),
                ])->load(['colaborador', 'capacitacion']);

                if (!$request->user()->isAdmin()) {
                    \App\Models\Notificacion::avisarAdministradores(
                        'Evidencia subida',
                        "{$evidencia->colaborador->nombre_completo} subió una evidencia de «{$evidencia->capacitacion->nombre}».",
                        'evidencia_subida',
                        '/evidencias',
                        $evidencia,
                    );
                }

                return $evidencia;
            });
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($path);
            throw $exception;
        }

        return $this->success(new EvidenciaResource($evidencia), 'Evidencia subida exitosamente', 201);
    }

    public function adjuntarArchivo(Request $request, Evidencia $evidencia)
    {
        $request->validate([
            'archivo' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,mp4,avi,mov', 'max:10240'],
        ]);

        $disk = Storage::disk('public');
        $path = $request->file('archivo')->store('evidencias', 'public');
        if (! $path) {
            return $this->error('No se pudo guardar el archivo', 503);
        }

        try {
            $updated = Evidencia::whereKey($evidencia->getKey())
                ->where('archivo', $evidencia->archivo)
                ->update(['archivo' => $path]);
        } catch (\Throwable $error) {
            $disk->delete($path);
            throw $error;
        }

        if ($updated !== 1) {
            $disk->delete($path);

            return $this->error('La evidencia cambió. Actualiza la lista y vuelve a intentar.', 409);
        }

        return $this->success(new EvidenciaResource($evidencia->fresh()), 'Archivo adjuntado');
    }

    public function download(Evidencia $evidencia)
    {
        if (!Storage::disk('public')->exists($evidencia->archivo)) {
            return $this->error('Archivo no encontrado', 404);
        }

        return Storage::disk('public')->download($evidencia->archivo);
    }

    public function destroy(Evidencia $evidencia)
    {
        if ($evidencia->archivo) {
            Storage::disk('public')->delete($evidencia->archivo);
        }

        $evidencia->delete();

        return $this->success(null, 'Evidencia eliminada correctamente');
    }

    public function capacitacionesSinEvidencia()
    {
        $capacitaciones = Capacitacion::where('estado', 'completo')
            ->whereDoesntHave('evidencias')
            ->with(['categoria'])
            ->get();

        return $this->success($capacitaciones, 'Capacitaciones completas sin evidencias');
    }
}
