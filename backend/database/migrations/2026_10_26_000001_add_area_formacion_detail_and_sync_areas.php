<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $areasFormacion = [
        ['nombre' => 'Formación técnica/puesto de trabajo', 'descripcion' => 'Formación técnica y relacionada con el puesto de trabajo'],
        ['nombre' => 'Formación pedagógica', 'descripcion' => 'Formación en pedagogía y metodología educativa'],
        ['nombre' => 'Formación en SYSO, Medio Ambiente, Soborno, Calidad', 'descripcion' => 'Formación en seguridad y salud ocupacional, medio ambiente, prevención del soborno y calidad'],
        ['nombre' => 'Formación en Investigación, Aseguramiento de la calidad', 'descripcion' => 'Formación en investigación y aseguramiento de la calidad'],
        ['nombre' => 'Otros', 'descripcion' => 'Otra área de formación; se debe especificar'],
    ];

    private array $categoriasAnteriores = [
        'Tecnología', 'Administración', 'Pedagogía', 'Idiomas',
        'Salud', 'Calidad', 'Liderazgo', 'Seguridad',
    ];

    private array $capacitacionesEjemplo = [
        'Introducción a la Programación con Python' => ['anterior' => 'Tecnología', 'nuevo' => 'Formación técnica/puesto de trabajo'],
        'Gestión de Redes y Seguridad Informática' => ['anterior' => 'Tecnología', 'nuevo' => 'Formación técnica/puesto de trabajo'],
        'Metodologías Ágiles de Desarrollo' => ['anterior' => 'Tecnología', 'nuevo' => 'Formación técnica/puesto de trabajo'],
        'Inteligencia Artificial Aplicada a la Educación' => ['anterior' => 'Tecnología', 'nuevo' => 'Formación pedagógica'],
        'Diseño de Interfaces de Usuario' => ['anterior' => 'Tecnología', 'nuevo' => 'Formación técnica/puesto de trabajo'],
        'Inglés Técnico para el ámbito laboral' => ['anterior' => 'Idiomas', 'nuevo' => 'Formación técnica/puesto de trabajo'],
        'Gestión de Calidad ISO 9001' => ['anterior' => 'Calidad', 'nuevo' => 'Formación en SYSO, Medio Ambiente, Soborno, Calidad'],
        'Primeros Auxilios y RCP' => ['anterior' => 'Salud', 'nuevo' => 'Formación en SYSO, Medio Ambiente, Soborno, Calidad'],
    ];

    public function up(): void
    {
        if (!Schema::hasColumn('capacitaciones', 'area_formacion_detalle')) {
            Schema::table('capacitaciones', function (Blueprint $table) {
                $table->string('area_formacion_detalle')->nullable();
            });
        }

        $now = now();
        foreach ($this->areasFormacion as $area) {
            $existing = DB::table('categorias')->where('nombre', $area['nombre'])->first();
            if ($existing) {
                DB::table('categorias')->where('id', $existing->id)->update([
                    'descripcion' => $area['descripcion'],
                    'activo' => true,
                    'updated_at' => $now,
                ]);
            } else {
                DB::table('categorias')->insert([
                    ...$area,
                    'activo' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        foreach ($this->capacitacionesEjemplo as $nombre => $clasificacion) {
            $areaId = DB::table('categorias')->where('nombre', $clasificacion['nuevo'])->value('id');
            if ($areaId) {
                DB::table('capacitaciones')->where('nombre', $nombre)->update(['categoria_id' => $areaId]);
            }
        }

        foreach ($this->categoriasAnteriores as $nombre) {
            $categoriaAnterior = DB::table('categorias')->where('nombre', $nombre)->first();
            if ($categoriaAnterior) $this->deleteIfUnused($categoriaAnterior->id);
        }
    }

    public function down(): void
    {
        $descripcionesAnteriores = [
            'Tecnología' => 'Formación en tecnologías de la información',
            'Administración' => 'Formación en gestión administrativa y empresarial',
            'Pedagogía' => 'Formación en metodología educativa',
            'Idiomas' => 'Formación en idiomas extranjeros',
            'Salud' => 'Formación en salud y seguridad',
            'Calidad' => 'Formación en gestión de calidad',
            'Liderazgo' => 'Formación en habilidades de liderazgo',
            'Seguridad' => 'Formación en seguridad e higiene',
        ];

        foreach ($descripcionesAnteriores as $nombre => $descripcion) {
            DB::table('categorias')->updateOrInsert(
                ['nombre' => $nombre],
                ['descripcion' => $descripcion, 'activo' => true, 'updated_at' => now()]
            );
        }

        foreach ($this->capacitacionesEjemplo as $nombre => $clasificacion) {
            $areaAnteriorId = DB::table('categorias')->where('nombre', $clasificacion['anterior'])->value('id');
            if ($areaAnteriorId) {
                DB::table('capacitaciones')->where('nombre', $nombre)->update(['categoria_id' => $areaAnteriorId]);
            }
        }

        DB::table('categorias')
            ->whereIn('nombre', array_column($this->areasFormacion, 'nombre'))
            ->update(['activo' => false, 'updated_at' => now()]);

        if (Schema::hasColumn('capacitaciones', 'area_formacion_detalle')) {
            Schema::table('capacitaciones', function (Blueprint $table) {
                $table->dropColumn('area_formacion_detalle');
            });
        }
    }

    private function deleteIfUnused(int $categoriaId): void
    {
        $usedByCapacitaciones = DB::table('capacitaciones')->where('categoria_id', $categoriaId)->exists();
        $usedByDiagnosticos = DB::table('diagnosticos')->where('categoria_id', $categoriaId)->exists();

        if (!$usedByCapacitaciones && !$usedByDiagnosticos) {
            DB::table('categorias')->where('id', $categoriaId)->delete();
        } else {
            DB::table('categorias')->where('id', $categoriaId)->update(['activo' => false, 'updated_at' => now()]);
        }
    }
};
