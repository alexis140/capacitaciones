<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('colaboradores', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('apellidos');
            $table->string('correo')->unique();
            $table->string('telefono')->nullable();
            $table->string('cargo')->nullable();
            $table->string('area')->nullable();
            $table->string('carrera_departamento')->nullable();
            $table->enum('estado', ['activo', 'inactivo'])->default('activo');
            $table->string('foto')->nullable();
            $table->foreignId('area_id')->nullable()->constrained('areas')->onDelete('set null');
            $table->boolean('activo')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('correo');
            $table->index('estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('colaboradores');
    }
};
