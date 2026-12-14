<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\TipoFormacion;
use App\Models\Especialidad;
use App\Models\Instructor;
use App\Models\Institucion;
use App\Models\Modalidad;
use App\Models\Area;
use Illuminate\Database\Seeder;

class CatalogoSeeder extends Seeder
{
    public function run(): void
    {
        $categorias = [
            ['nombre' => 'Formación técnica/puesto de trabajo', 'descripcion' => 'Formación técnica y relacionada con el puesto de trabajo'],
            ['nombre' => 'Formación pedagógica', 'descripcion' => 'Formación en pedagogía y metodología educativa'],
            ['nombre' => 'Formación en SYSO, Medio Ambiente, Soborno, Calidad', 'descripcion' => 'Formación en seguridad y salud ocupacional, medio ambiente, prevención del soborno y calidad'],
            ['nombre' => 'Formación en Investigación, Aseguramiento de la calidad', 'descripcion' => 'Formación en investigación y aseguramiento de la calidad'],
            ['nombre' => 'Otros', 'descripcion' => 'Otra área de formación; se debe especificar'],
        ];

        Categoria::whereNotIn('nombre', array_column($categorias, 'nombre'))->update(['activo' => false]);

        foreach ($categorias as $c) {
            Categoria::updateOrCreate(['nombre' => $c['nombre']], [...$c, 'activo' => true]);
        }

        $tiposFormacion = [
            ['nombre' => 'Curso', 'descripcion' => 'Capacitación de corta duración'],
            ['nombre' => 'Taller', 'descripcion' => 'Sesión práctica orientada'],
            ['nombre' => 'Diplomado', 'descripcion' => 'Programa formativo con múltiples módulos'],
            ['nombre' => 'Seminario', 'descripcion' => 'Charla o presentación especializada'],
            ['nombre' => 'Conferencia', 'descripcion' => 'Evento de carácter informativo'],
            ['nombre' => 'Especialización', 'descripcion' => 'Profundización en un área específica'],
        ];

        foreach ($tiposFormacion as $t) {
            TipoFormacion::firstOrCreate(['nombre' => $t['nombre']], $t);
        }

        $especialidades = [
            ['nombre' => 'Desarrollo de Software', 'descripcion' => 'Programación y desarrollo de aplicaciones'],
            ['nombre' => 'Redes y Seguridad', 'descripcion' => 'Administración de redes y ciberseguridad'],
            ['nombre' => 'Diseño Gráfico', 'descripcion' => 'Diseño y maquetación gráfica'],
            ['nombre' => 'Gestión de Proyectos', 'descripcion' => 'Metodologías de gestión de proyectos'],
            ['nombre' => 'Recursos Humanos', 'descripcion' => 'Gestión del talento humano'],
            ['nombre' => 'Contabilidad', 'descripcion' => 'Contabilidad y finanzas'],
            ['nombre' => 'Inglés Técnico', 'descripcion' => 'Inglés para fines técnicos'],
            ['nombre' => 'Español Técnico', 'descripcion' => 'Español técnico y redacción'],
        ];

        foreach ($especialidades as $e) {
            Especialidad::firstOrCreate(['nombre' => $e['nombre']], $e);
        }

        $modalidades = [
            ['nombre' => 'Presencial', 'descripcion' => 'Formación en aula presencial'],
            ['nombre' => 'Virtual', 'descripcion' => 'Formación en línea'],
            ['nombre' => 'Híbrida', 'descripcion' => 'Combinación de presencial y virtual'],
            ['nombre' => 'Autodidacta', 'descripcion' => 'Aprendizaje independiente con guía'],
        ];

        foreach ($modalidades as $m) {
            Modalidad::firstOrCreate(['nombre' => $m['nombre']], $m);
        }

        $areas = [
            ['nombre' => 'Desarrollo Académico', 'descripcion' => 'Área de desarrollo académico'],
            ['nombre' => 'Recursos Humanos', 'descripcion' => 'Área de recursos humanos'],
            ['nombre' => 'Informática', 'descripcion' => 'Área de informática'],
            ['nombre' => 'Infraestructura', 'descripcion' => 'Área de infraestructura'],
            ['nombre' => 'Finanzas', 'descripcion' => 'Área financiera'],
            ['nombre' => 'Dirección', 'descripcion' => 'Área directiva'],
            ['nombre' => 'Biblioteca', 'descripcion' => 'Área de biblioteca y recursos'],
            ['nombre' => 'Vinculación', 'descripcion' => 'Área de vinculación con el medio'],
        ];

        foreach ($areas as $a) {
            Area::firstOrCreate(['nombre' => $a['nombre']], $a);
        }

        $instituciones = [
            ['nombre' => 'ITCHA', 'email' => 'info@itcha.edu.sv', 'telefono' => '2471-2100', 'direccion' => 'Calle del Carmen, Chalatenango'],
            ['nombre' => 'MINED', 'email' => 'mined@mined.gob.sv', 'telefono' => '2231-2100', 'direccion' => 'San Salvador'],
            ['nombre' => 'CONOCER', 'email' => 'conocer@conocer.gob.sv', 'telefono' => '2222-2100', 'direccion' => 'San Salvador'],
        ];

        foreach ($instituciones as $i) {
            Institucion::firstOrCreate(['nombre' => $i['nombre']], $i);
        }

        $instructores = [
            ['nombre' => 'Instructor', 'apellidos' => 'Demostracion', 'email' => 'instructor.demo1@example.invalid', 'telefono' => null, 'especialidad' => 'Desarrollo de Software'],
            ['nombre' => 'Instructor', 'apellidos' => 'Demostracion', 'email' => 'instructor.demo2@example.invalid', 'telefono' => null, 'especialidad' => 'Redes y Seguridad'],
            ['nombre' => 'Instructor', 'apellidos' => 'Demostracion', 'email' => 'instructor.demo3@example.invalid', 'telefono' => null, 'especialidad' => 'Gestión de Proyectos'],
        ];

        foreach ($instructores as $i) {
            Instructor::firstOrCreate(
                ['email' => $i['email']],
                $i
            );
        }
    }
}
