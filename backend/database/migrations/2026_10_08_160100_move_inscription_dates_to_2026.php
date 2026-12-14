<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private string $backupTable = 'inscripcion_fechas_2026_backup';

    public function up(): void
    {
        if (!Schema::hasTable($this->backupTable)) {
            Schema::create($this->backupTable, function (Blueprint $table) {
                $table->unsignedBigInteger('inscripcion_id')->primary();
                $table->date('fecha_original');
            });
        }

        DB::transaction(function () {
            $inscripciones = DB::table('inscripciones')
                ->whereNotNull('fecha')
                ->whereYear('fecha', '!=', 2026)
                ->get(['id', 'fecha']);

            foreach ($inscripciones as $inscripcion) {
                $fechaOriginal = (string) $inscripcion->fecha;
                $date = new DateTimeImmutable($fechaOriginal);
                $month = (int) $date->format('n');
                $day = (int) $date->format('j');
                while (!checkdate($month, $day, 2026)) {
                    $day--;
                }
                $fechaNueva = sprintf('2026-%02d-%02d', $month, $day);

                DB::table($this->backupTable)->updateOrInsert(
                    ['inscripcion_id' => $inscripcion->id],
                    ['fecha_original' => $fechaOriginal]
                );
                DB::table('inscripciones')->where('id', $inscripcion->id)->update(['fecha' => $fechaNueva]);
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
                DB::table('inscripciones')->where('id', $original->inscripcion_id)->update([
                    'fecha' => $original->fecha_original,
                ]);
            }
        });

        Schema::dropIfExists($this->backupTable);
    }
};
