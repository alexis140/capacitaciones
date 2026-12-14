<?php

use App\Models\Inscripcion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $events = DB::table('notificaciones as evento')
            ->join('inscripciones as inscripcion', 'inscripcion.id', '=', 'evento.notificable_id')
            ->where('evento.notificable_type', Inscripcion::class)
            ->where('evento.tipo', 'capacitacion_completada')
            ->whereNotNull('evento.created_at')
            ->where('inscripcion.estado', 'completado')
            ->whereNull('inscripcion.fecha_finalizacion')
            ->get(['inscripcion.id', 'evento.created_at'])
            ->groupBy('id');

        foreach ($events as $id => $notifications) {
            // Several administrators can receive a notification for the same completion.
            $dates = $notifications->map(fn ($event) => Carbon::parse($event->created_at, 'UTC')
                ->setTimezone('America/El_Salvador')->toDateString())->unique();

            if ($dates->count() === 1) {
                DB::table('inscripciones')->where('id', $id)
                    ->where('estado', 'completado')->whereNull('fecha_finalizacion')
                    ->update(['fecha_finalizacion' => $dates->first()]);
            }
        }
    }

    public function down(): void
    {
        // Keep verified dates, which are indistinguishable from later recorded completions.
    }
};
