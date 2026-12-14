<?php

namespace Database\Seeders;

use App\Models\Colaborador;
use App\Models\Area;
use Illuminate\Database\Seeder;

class ColaboradorSeeder extends Seeder
{
    public function run(): void
    {
        $areaDefault = Area::first();

        $colaboradores = array_map(fn ($i) => "Docente Demo " . $i, range(1, 39));

        foreach ($colaboradores as $nombreCompleto) {
            $partes = explode(' ', $nombreCompleto);
            $nombre = array_shift($partes);
            $apellidos = implode(' ', $partes);

            $correo = strtolower(
                str_replace(' ', '.', str_replace(['á', 'é', 'í', 'ó', 'ú', 'ñ'], ['a', 'e', 'i', 'o', 'u', 'n'], $nombreCompleto))
            ) . '@itcha.edu.sv';

            Colaborador::firstOrCreate(
                ['correo' => $correo],
                [
                    'nombre' => $nombre,
                    'apellidos' => $apellidos,
                    'correo' => $correo,
                    'telefono' => null,
                    'cargo' => 'Docente',
                    'area' => $areaDefault ? $areaDefault->nombre : 'ITCHA',
                    'carrera_departamento' => 'ITCHA',
                    'estado' => 'activo',
                    'foto' => null,
                    'area_id' => $areaDefault ? $areaDefault->id : null,
                    'activo' => true,
                ]
            );
        }

        $this->command->info('39 colaboradores creados');
    }
}
