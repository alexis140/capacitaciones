<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('diplomas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inscripcion_id')->nullable()->constrained('inscripciones')->onDelete('set null');
            $table->foreignId('colaborador_id')->constrained('colaboradores')->onDelete('cascade');
            $table->foreignId('capacitacion_id')->constrained('capacitaciones')->onDelete('cascade');
            $table->string('archivo');
            $table->string('tipo')->default('diploma');
            $table->date('fecha_recepcion')->nullable();
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->index(['colaborador_id', 'capacitacion_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('diplomas');
    }
};
