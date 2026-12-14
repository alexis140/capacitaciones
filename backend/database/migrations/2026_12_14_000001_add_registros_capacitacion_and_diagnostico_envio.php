<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registros_capacitacion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('nombre_colaborador');
            $table->string('capacitacion');
            $table->date('fecha');
            $table->decimal('horas', 7, 2);
            $table->timestamps();
            $table->index(['user_id', 'id']);
        });

        Schema::table('diagnosticos', function (Blueprint $table) {
            $table->uuid('envio_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('diagnosticos', function (Blueprint $table) {
            $table->dropColumn('envio_id');
        });
        Schema::dropIfExists('registros_capacitacion');
    }
};
