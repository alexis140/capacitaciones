<?php

namespace App\Http\Controllers;

use App\Http\Resources\DiplomaResource;
use App\Models\Capacitacion;
use App\Models\Diploma;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DiplomaController extends Controller
{
    public function index(Request $request)
    {
        $query = Diploma::with(['colaborador.area', 'capacitacion.categoria']);

        foreach (['colaborador_id', 'capacitacion_id', 'tipo'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->input($filter));
            }
        }

        if ($request->filled('fecha_desde')) {
            $query->whereDate('fecha_recepcion', '>=', $request->input('fecha_desde'));
        }
        if ($request->filled('fecha_hasta')) {
            $query->whereDate('fecha_recepcion', '<=', $request->input('fecha_hasta'));
        }
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($query) use ($search) {
                $query->where('tipo', 'like', "%{$search}%")
                    ->orWhere('observaciones', 'like', "%{$search}%")
                    ->orWhereHas('colaborador', fn ($q) => $q->where('nombre', 'like', "%{$search}%")
                        ->orWhere('apellidos', 'like', "%{$search}%"))
                    ->orWhereHas('capacitacion', fn ($q) => $q->where('nombre', 'like', "%{$search}%"));
            });
        }

        $perPage = min(max((int) $request->input('per_page', 15), 1), 100);
        return DiplomaResource::collection($query->latest()->paginate($perPage));
    }

    public function store(Request $request)
    {
        $validated = $this->validateDiploma($request, true);
        $validated['archivo'] = $request->file('archivo')->store('diplomas', 'public');
        if (!$validated['archivo']) {
            return $this->error('No se pudo guardar el archivo', 503);
        }

        try {
            $diploma = \Illuminate\Support\Facades\DB::transaction(function () use ($validated, $request) {
                $diploma = Diploma::create($validated)->load(['colaborador.area', 'capacitacion.categoria']);

                if (!$request->user()->isAdmin()) {
                    \App\Models\Notificacion::avisarAdministradores(
                        'Diploma subido',
                        "{$diploma->colaborador->nombre_completo} subió un diploma de «{$diploma->capacitacion->nombre}».",
                        'diploma_subido',
                        '/diplomas',
                        $diploma,
                    );
                }

                return $diploma;
            });
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($validated['archivo']);
            throw $exception;
        }

        return $this->success(new DiplomaResource($diploma), 'Diploma guardado correctamente', 201);
    }

    public function show(Diploma $diploma)
    {
        $diploma->load(['colaborador.area', 'capacitacion.categoria']);
        return $this->success(new DiplomaResource($diploma), 'Diploma obtenido');
    }

    public function update(Request $request, Diploma $diploma)
    {
        $validated = $this->validateDiploma($request, false);
        $oldFile = $diploma->archivo;

        if ($request->hasFile('archivo')) {
            $validated['archivo'] = $request->file('archivo')->store('diplomas', 'public');
        }

        $diploma->update($validated);
        if (isset($validated['archivo']) && $oldFile !== $validated['archivo']) {
            Storage::disk('public')->delete($oldFile);
        }

        $diploma->load(['colaborador.area', 'capacitacion.categoria']);
        return $this->success(new DiplomaResource($diploma), 'Diploma actualizado correctamente');
    }

    public function destroy(Diploma $diploma)
    {
        if ($diploma->archivo) {
            Storage::disk('public')->delete($diploma->archivo);
        }
        $diploma->delete();
        return $this->success(null, 'Diploma eliminado correctamente');
    }

    public function download(Diploma $diploma)
    {
        if (!$diploma->archivo || !Storage::disk('public')->exists($diploma->archivo)) {
            return $this->error('El archivo del diploma no está disponible', 404);
        }
        return Storage::disk('public')->download($diploma->archivo);
    }

    public function capacitacionesSinEvidencia()
    {
        $capacitaciones = Capacitacion::where('estado', 'completo')
            ->whereDoesntHave('diplomas')
            ->with(['categoria', 'instructor'])
            ->orderBy('nombre')
            ->get();

        return $this->success($capacitaciones, 'Capacitaciones completas sin diploma');
    }

    private function validateDiploma(Request $request, bool $creating): array
    {
        return $request->validate([
            'inscripcion_id' => ['nullable', 'exists:inscripciones,id'],
            'colaborador_id' => [$creating ? 'required' : 'sometimes', 'exists:colaboradores,id'],
            'capacitacion_id' => [$creating ? 'required' : 'sometimes', 'exists:capacitaciones,id'],
            'archivo' => [$creating ? 'required' : 'sometimes', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'tipo' => [$creating ? 'required' : 'sometimes', 'string', 'in:diploma,certificado'],
            'fecha_recepcion' => ['nullable', 'date'],
            'observaciones' => ['nullable', 'string', 'max:5000'],
        ]);
    }
}
