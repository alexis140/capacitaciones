<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private string $backupTable = 'capacitacion_fechas_2026_backup';

    public function up(): void
    {
        if (!Schema::hasTable($this->backupTable)) {
            Schema::create($this->backupTable, function (Blueprint $table) {
                $table->unsignedBigInteger('capacitacion_id')->primary();
                $table->date('fecha_inicio_original');
                $table->date('fecha_fin_original')->nullable();
            });
        }

        DB::transaction(function () {
            $capacitaciones = DB::table('capacitaciones')
                ->whereYear('fecha_inicio', '!=', 2026)
                ->get(['id', 'fecha_inicio', 'fecha_fin']);

            foreach ($capacitaciones as $capacitacion) {
                $fechaInicioOriginal = (string) $capacitacion->fecha_inicio;
                $fechaFinOriginal = $capacitacion->fecha_fin ? (string) $capacitacion->fecha_fin : null;
                $diferenciaAnios = 2026 - (int) date('Y', strtotime($fechaInicioOriginal));
                $fechaInicioNueva = $this->dateInYear($fechaInicioOriginal, 2026);
                $fechaFinNueva = $fechaFinOriginal
                    ? $this->dateInYear($fechaFinOriginal, (int) date('Y', strtotime($fechaFinOriginal)) + $diferenciaAnios)
                    : null;

                DB::table($this->backupTable)->updateOrInsert(
                    ['capacitacion_id' => $capacitacion->id],
                    [
                        'fecha_inicio_original' => $fechaInicioOriginal,
                        'fecha_fin_original' => $fechaFinOriginal,
                    ]
                );

                DB::table('capacitaciones')->where('id', $capacitacion->id)->update([
                    'fecha_inicio' => $fechaInicioNueva,
                    'fecha_fin' => $fechaFinNueva,
                ]);
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable($this->backupTable)) {
            return;
        }

        DB::transaction(function () {
            foreach (DB::table($this->backupTable)->get() as $original) {
                DB::table('capacitaciones')->where('id', $original->capacitacion_id)->update([
                    'fecha_inicio' => $original->fecha_inicio_original,
                    'fecha_fin' => $original->fecha_fin_original,
                ]);
            }
        });

        Schema::dropIfExists($this->backupTable);
    }

    private function dateInYear(string $date, int $year): string
    {
        $parsed = new DateTimeImmutable($date);
        $month = (int) $parsed->format('n');
        $day = (int) $parsed->format('j');
        while (!checkdate($month, $day, $year)) {
            $day--;
        }

        return sprintf('%04d-%02d-%02d', $year, $month, $day);
    }
};
