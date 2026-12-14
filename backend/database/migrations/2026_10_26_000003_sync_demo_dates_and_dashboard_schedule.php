<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private array $sampleDates = [
        'Introducción a la Programación con Python' => ['02-01', '04-30'],
        'Gestión de Redes y Seguridad Informática' => ['03-15', '06-15'],
        'Metodologías Ágiles de Desarrollo' => ['05-10', '05-12'],
        'Inteligencia Artificial Aplicada a la Educación' => ['06-01', '06-01'],
        'Diseño de Interfaces de Usuario' => ['07-15', '09-15'],
        'Inglés Técnico para el ámbito laboral' => ['03-01', '07-31'],
        'Gestión de Calidad ISO 9001' => ['11-05', '11-06'],
        'Primeros Auxilios y RCP' => ['11-18', '11-20'],
    ];

    public function up(): void
    {
        $year = now()->year;

        foreach ($this->sampleDates as $name => [$start, $end]) {
            $fechaInicio = sprintf('%04d-%s', $year, $start);
            $fechaFin = sprintf('%04d-%s', $year, $end);
            $trainings = DB::table('capacitaciones')
                ->where('nombre', $name)
                ->where('observaciones', 'Capacitación institucional del ITCHA')
                ->get(['id']);

            foreach ($trainings as $training) {
                DB::table('capacitaciones')->where('id', $training->id)->update([
                    'fecha_inicio' => $fechaInicio,
                    'fecha_fin' => $fechaFin,
                ]);

                DB::table('inscripciones')
                    ->where('capacitacion_id', $training->id)
                    ->where('fecha', '<>', $fechaInicio)
                    ->update(['fecha' => $fechaInicio]);

                DB::table('diplomas')
                    ->where('capacitacion_id', $training->id)
                    ->where('archivo', 'like', '%placeholder.pdf')
                    ->where(function ($query) use ($fechaFin) {
                        $query->whereNull('fecha_recepcion')->orWhere('fecha_recepcion', '<>', $fechaFin);
                    })
                    ->update(['fecha_recepcion' => $fechaFin]);

                DB::table('evidencias')
                    ->where('capacitacion_id', $training->id)
                    ->where('archivo', 'like', '%placeholder.pdf')
                    ->where(function ($query) use ($fechaFin) {
                        $query->whereNull('fecha_subida')->orWhere('fecha_subida', '<>', $fechaFin);
                    })
                    ->update(['fecha_subida' => $fechaFin]);
            }
        }
    }

    public function down(): void
    {
        // Keep sample records aligned with the active year if this migration is rolled back.
    }
};
