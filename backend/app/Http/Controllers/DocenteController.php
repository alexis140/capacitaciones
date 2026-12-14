<?php

namespace App\Http\Controllers;

use App\Models\Colaborador;
use App\Models\Diagnostico;
use App\Models\Evidencia;
use App\Models\Notificacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DocenteController extends Controller
{
    private function perfil(Request $request): ?Colaborador
    {
        return Colaborador::activo()->where('usuario_id', $request->user()->id)->first();
    }

    public function evidencias(Request $request)
    {
        $perfil = $this->perfil($request);
        $inscripciones = $perfil?->inscripciones()->where('estado', '!=', 'cancelado')
            ->whereHas('capacitacion', fn ($query) => $query->where('activo', true))
            ->with('capacitacion:id,nombre')->latest()->get() ?? [];
        return $this->success([
            'vinculado' => (bool) $perfil,
            'diplomas' => $perfil?->diplomas()->with('capacitacion:id,nombre')->latest()->get() ?? [],
            'inscripciones' => $inscripciones,
            'evidencias' => $perfil?->evidencias()->with('capacitacion:id,nombre')->latest()->get() ?? [],
        ]);
    }

    public function subir(Request $request, EvidenciaController $archivos)
    {
        $perfil = $this->perfil($request);
        abort_unless($perfil, 403, 'Solicita la vinculación de tu cuenta con tu ficha de colaborador.');
        $request->validate(['inscripcion_id' => ['required', 'integer']]);
        $inscripcion = $perfil->inscripciones()->whereIn('estado', ['asistiendo', 'completado'])
            ->whereHas('capacitacion', fn ($query) => $query->where('activo', true))
            ->findOrFail($request->input('inscripcion_id'));
        $request->merge([
            'colaborador_id' => $perfil->id,
            'capacitacion_id' => $inscripcion->capacitacion_id,
            'fecha_subida' => now()->toDateString(),
            'tipo' => 'evidencia',
        ]);
        return $archivos->store($request);
    }

    public function archivo(Request $request, Evidencia $evidencia, EvidenciaController $archivos)
    {
        abort_unless($this->perfil($request)?->id === $evidencia->colaborador_id, 404);
        return $archivos->download($evidencia);
    }

    public function subirDiploma(Request $request, DiplomaController $archivos)
    {
        $perfil = $this->perfil($request);
        abort_unless($perfil, 403);
        $request->validate(['inscripcion_id' => ['required', 'integer'], 'archivo' => ['required','file','mimes:pdf,jpg,jpeg,png','max:5120']]);
        $i = $perfil->inscripciones()->where('estado', 'completado')
            ->whereHas('capacitacion', fn ($query) => $query->where('activo', true))
            ->findOrFail($request->input('inscripcion_id'));
        $request->merge(['colaborador_id'=>$perfil->id,'capacitacion_id'=>$i->capacitacion_id,'fecha_recepcion'=>now()->toDateString(),'tipo'=>'diploma']);
        return $archivos->store($request);
    }
    public function archivoDiploma(Request $request, \App\Models\Diploma $diploma, DiplomaController $archivos)
    {
        abort_unless($this->perfil($request)?->id === $diploma->colaborador_id, 404);
        return $archivos->download($diploma);
    }
    public function eliminarEvidencia(Request $request, Evidencia $evidencia, EvidenciaController $archivos)
    {
        abort_unless($this->perfil($request)?->id === $evidencia->colaborador_id, 404);
        return $archivos->destroy($evidencia);
    }

    public function eliminarDiploma(Request $request, \App\Models\Diploma $diploma, DiplomaController $archivos)
    {
        abort_unless($this->perfil($request)?->id === $diploma->colaborador_id, 404);
        return $archivos->destroy($diploma);
    }

    public function progreso(Request $request, int $inscripcion)
    {
        $perfil = $this->perfil($request);
        abort_unless($perfil, 403);
        $data = $request->validate([
            'accion' => 'required|in:iniciar,registrar_horas,finalizar',
            'horas' => 'required_if:accion,registrar_horas|integer|min:0',
        ]);
        $accion = $data['accion'];
        return DB::transaction(function () use ($perfil, $inscripcion, $accion, $data) {
            $i = $perfil->inscripciones()->whereHas('capacitacion',fn($q)=>$q->where('activo',true))->lockForUpdate()->findOrFail($inscripcion);
            if ($accion === 'iniciar') {
                abort_unless(in_array($i->estado,['pendiente','asistiendo']),422,'No se puede iniciar esta inscripcion.');
                if ($i->estado === 'asistiendo') return $this->success($i);
                $i->update(['estado'=>'asistiendo']);
                $titulo = 'Capacitación iniciada';
                $tipo = 'capacitacion_iniciada';
                $detalle = 'inició la capacitación';
            } elseif ($accion === 'registrar_horas') {
                abort_unless($i->estado === 'asistiendo', 422, 'La capacitación debe estar iniciada.');
                abort_if($data['horas'] > $i->capacitacion->horas, 422, 'Las horas superan la duración de la capacitación.');
                if ($i->horas === (int) $data['horas']) return $this->success($i);
                $i->update(['horas' => $data['horas']]);
                $titulo = 'Horas registradas';
                $tipo = 'horas_registradas';
                $detalle = "actualizó a {$i->horas} el total de horas en";
            } else {
                if ($i->estado === 'completado') return $this->success($i);
                abort_unless($i->estado === 'asistiendo',422,'Primero inicia la capacitacion.');
                $disk = Storage::disk('public');
                $tieneEvidencia = $i->evidencias()->whereNotNull('archivo')
                    ->whereNotIn('archivo', ['', 'evidencias/placeholder.pdf'])
                    ->pluck('archivo')->contains(fn ($path) => $disk->exists($path));
                abort_unless($tieneEvidencia, 422, 'Adjunta una evidencia disponible antes de finalizar.');
                $i->update(['estado'=>'completado','horas'=>$i->capacitacion->horas]);
                $titulo = 'Capacitación finalizada';
                $tipo = 'capacitacion_completada';
                $detalle = 'finalizó la capacitación';
            }
            Notificacion::avisarAdministradores($titulo, "{$perfil->nombre_completo} {$detalle} «{$i->capacitacion->nombre}».", $tipo, '/inscripciones', $i);

            return $this->success($i->fresh());
        });
    }
    public function necesidades(Request $request)
    {
        $perfil = $this->perfil($request);
        return $this->success(Diagnostico::where('user_id', $request->user()->id)
            ->when($perfil, fn ($q) => $q->orWhere('colaborador_id', $perfil->id))
            ->latest()->orderByDesc('id')->get(['id', 'envio_id', 'tema', 'prioridad', 'estado', 'fecha', 'competencias', 'duracion_horas', 'grupo', 'dirigido_a']));
    }

    public function registrar(Request $request)
    {
        $data = $request->validate($this->reglasNecesidad());
        $item = Diagnostico::create($data + $this->datosSolicitante($request));

        return $this->success($item, 'Necesidad registrada', 201);
    }

    public function registrarEnvio(Request $request)
    {
        $reglas = ['necesidades' => ['required', 'array', 'list', 'min:1', 'max:3']];
        $campos = $this->reglasNecesidad();
        $reglas['necesidades.*'] = ['required', 'array:'.implode(',', array_keys($campos))];
        foreach ($campos as $campo => $validaciones) {
            $reglas['necesidades.*.'.$campo] = $validaciones;
        }

        $data = $request->validate($reglas);
        $datosComunes = $this->datosSolicitante($request) + ['envio_id' => (string) Str::uuid()];
        $items = DB::transaction(fn () => array_map(
            fn ($necesidad) => Diagnostico::create($necesidad + $datosComunes),
            $data['necesidades'],
        ));

        return $this->success($items, 'Diagnóstico registrado', 201);
    }

    private function reglasNecesidad(): array
    {
        return [
            'competencias' => ['required','string','max:3000'],
            'duracion_horas' => ['required','numeric','min:0.01','max:99999.99','decimal:0,2'],
            'grupo' => ['required', Rule::in(Diagnostico::GRUPOS)],
            'fecha' => ['required','date'],
            'tema' => ['required', 'string', 'max:255'],
            'prioridad' => ['required', Rule::in(Diagnostico::prioridades())],
            'justificacion' => ['nullable', 'string'],
        ];
    }

    private function datosSolicitante(Request $request): array
    {
        $perfil = $this->perfil($request);

        return [
            'user_id' => $request->user()->id,
            'colaborador_id' => $perfil?->id,
            'dirigido_a' => $perfil?->nombre_completo ?: $request->user()->name,
            'estado' => 'registrado',
        ];
    }
}
