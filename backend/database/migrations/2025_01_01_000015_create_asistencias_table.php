<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asistencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inscripcion_id')->constrained('inscripciones')->onDelete('cascade');
            $table->foreignId('colaborador_id')->constrained('colaboradores')->onDelete('cascade');
            $table->date('fecha');
            $table->integer('horas')->default(0);
            $table->enum('estado', ['presente', 'ausente', 'justificado'])->default('presente');
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->unique(['inscripcion_id', 'fecha']);
            $table->index('colaborador_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asistencias');
    }
};
