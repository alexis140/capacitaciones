<?php

namespace Database\Seeders;

use App\Models\Inscripcion;
use App\Models\Colaborador;
use App\Models\Capacitacion;
use App\Models\Diploma;
use App\Models\Evidencia;
use App\Models\Notificacion;
use Illuminate\Database\Seeder;

class InscripcionSeeder extends Seeder
{
    public function run(): void
    {
        $colaboradores = Colaborador::all();

        if ($colaboradores->isEmpty()) {
            return;
        }

        $capacitaciones = Capacitacion::whereIn('estado', ['completo', 'en_proceso'])->get();

        foreach ($capacitaciones as $capacitacion) {
            $colaboradoresSeleccionados = $colaboradores->shuffle()->take(min(3, $colaboradores->count()));

            foreach ($colaboradoresSeleccionados as $colaborador) {
                $existe = Inscripcion::where('capacitacion_id', $capacitacion->id)
                    ->where('colaborador_id', $colaborador->id)
                    ->exists();

                if (!$existe) {
                    $estado = $capacitacion->estado === 'completo' ? 'completado' : 'asistiendo';

                    $inscripcion = Inscripcion::create([
                        'capacitacion_id' => $capacitacion->id,
                        'colaborador_id' => $colaborador->id,
                        'fecha' => $capacitacion->fecha_inicio->format('Y-m-d'),
                        'horas' => $capacitacion->horas,
                        'estado' => $estado,
                    ]);

                    if ($capacitacion->estado === 'completo') {
                        Diploma::create([
                            'inscripcion_id' => $inscripcion->id,
                            'colaborador_id' => $colaborador->id,
                            'capacitacion_id' => $capacitacion->id,
                            'archivo' => 'diplomas/placeholder.pdf',
                            'tipo' => 'diploma',
                            'fecha_recepcion' => $capacitacion->fecha_fin,
                        ]);

                        Evidencia::create([
                            'inscripcion_id' => $inscripcion->id,
                            'colaborador_id' => $colaborador->id,
                            'capacitacion_id' => $capacitacion->id,
                            'archivo' => 'evidencias/placeholder.pdf',
                            'tipo' => 'certificado',
                            'descripcion' => 'Evidencia de capacitación completada',
                            'fecha_subida' => $capacitacion->fecha_fin,
                        ]);
                    }
                }
            }
        }

        if (!\App\Models\User::whereKey(1)->exists()) { return; }
        Notificacion::crear(
            'Bienvenido al sistema',
            'Bienvenido al Sistema de Gestión de Capacitaciones del ITCHA',
            'capacitacion_completada',
            '/dashboard'
        );
    }
}
