<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('diagnosticos', function (Blueprint $table) {
            $table->text('competencias')->nullable();
            $table->decimal('duracion_horas', 7, 2)->nullable();
            $table->string('grupo')->nullable();
            $table->string('dirigido_a')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('diagnosticos', fn (Blueprint $table) => $table->dropColumn(['competencias', 'duracion_horas', 'grupo', 'dirigido_a']));
    }
};
