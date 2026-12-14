<?php

namespace Database\Seeders;

use App\Models\Capacitacion;
use App\Models\Categoria;
use App\Models\TipoFormacion;
use App\Models\Especialidad;
use App\Models\Instructor;
use App\Models\Institucion;
use App\Models\Modalidad;
use Illuminate\Database\Seeder;

class CapacitacionSeeder extends Seeder
{
    public function run(): void
    {
        $year = now()->year;
        $categorias = Categoria::pluck('id', 'nombre');
        $tiposFormacion = TipoFormacion::pluck('id', 'nombre');
        $especialidades = Especialidad::pluck('id', 'nombre');
        $instructores = Instructor::pluck('id', 'email');
        $instituciones = Institucion::pluck('id', 'nombre');
        $modalidades = Modalidad::pluck('id', 'nombre');

        $capacitaciones = [
            [
                'nombre' => 'Introducción a la Programación con Python',
                'descripcion' => 'Curso básico de programación utilizando Python',
                'categoria' => 'Formación técnica/puesto de trabajo',
                'tipo_formacion' => 'Curso',
                'especialidad' => 'Desarrollo de Software',
                'instructor_email' => 'instructor.demo1@example.invalid',
                'institucion' => 'ITCHA',
                'fecha_inicio' => sprintf('%04d-02-01', $year),
                'fecha_fin' => sprintf('%04d-04-30', $year),
                'horas' => 60,
                'modalidad' => 'Presencial',
                'lugar' => 'Aula 101',
                'estado' => 'completo',
            ],
            [
                'nombre' => 'Gestión de Redes y Seguridad Informática',
                'descripcion' => 'Curso avanzado de administración de redes y ciberseguridad',
                'categoria' => 'Formación técnica/puesto de trabajo',
                'tipo_formacion' => 'Curso',
                'especialidad' => 'Redes y Seguridad',
                'instructor_email' => 'instructor.demo2@example.invalid',
                'institucion' => 'ITCHA',
                'fecha_inicio' => sprintf('%04d-03-15', $year),
                'fecha_fin' => sprintf('%04d-06-15', $year),
                'horas' => 80,
                'modalidad' => 'Presencial',
                'lugar' => 'Laboratorio de Redes',
                'estado' => 'completo',
            ],
            [
                'nombre' => 'Metodologías Ágiles de Desarrollo',
                'descripcion' => 'Curso sobre Scrum, Kanban y metodologías ágiles',
                'categoria' => 'Formación técnica/puesto de trabajo',
                'tipo_formacion' => 'Taller',
                'especialidad' => 'Desarrollo de Software',
                'instructor_email' => 'instructor.demo3@example.invalid',
                'institucion' => 'ITCHA',
                'fecha_inicio' => sprintf('%04d-05-10', $year),
                'fecha_fin' => sprintf('%04d-05-12', $year),
                'horas' => 24,
                'modalidad' => 'Presencial',
                'lugar' => 'Aula 203',
                'estado' => 'completo',
            ],
            [
                'nombre' => 'Inteligencia Artificial Aplicada a la Educación',
                'descripcion' => 'Explorando el uso de IA en procesos educativos',
                'categoria' => 'Formación pedagógica',
                'tipo_formacion' => 'Seminario',
                'especialidad' => 'Desarrollo de Software',
                'instructor_email' => 'instructor.demo4@example.invalid',
                'institucion' => 'ITCHA',
                'fecha_inicio' => sprintf('%04d-06-01', $year),
                'fecha_fin' => sprintf('%04d-06-01', $year),
                'horas' => 8,
                'modalidad' => 'Virtual',
                'lugar' => 'Plataforma Zoom',
                'estado' => 'en_espera',
            ],
            [
                'nombre' => 'Diseño de Interfaces de Usuario',
                'descripcion' => 'Curso de diseño UX/UI para aplicaciones web y móviles',
                'categoria' => 'Formación técnica/puesto de trabajo',
                'tipo_formacion' => 'Curso',
                'especialidad' => 'Diseño Gráfico',
                'instructor_email' => 'instructor.demo3@example.invalid',
                'institucion' => 'ITCHA',
                'fecha_inicio' => sprintf('%04d-07-15', $year),
                'fecha_fin' => sprintf('%04d-09-15', $year),
                'horas' => 48,
                'modalidad' => 'Virtual',
                'lugar' => 'Plataforma Google Meet',
                'estado' => 'en_proceso',
            ],
            [
                'nombre' => 'Inglés Técnico para el ámbito laboral',
                'descripcion' => 'Refuerzo de vocabulario técnico en inglés',
                'categoria' => 'Formación técnica/puesto de trabajo',
                'tipo_formacion' => 'Curso',
                'especialidad' => 'Inglés Técnico',
                'instructor_email' => 'instructor.demo5@example.invalid',
                'institucion' => 'ITCHA',
                'fecha_inicio' => sprintf('%04d-03-01', $year),
                'fecha_fin' => sprintf('%04d-07-31', $year),
                'horas' => 100,
                'modalidad' => 'Híbrida',
                'lugar' => 'Aula 102 y Plataforma Zoom',
                'estado' => 'en_proceso',
            ],
            [
                'nombre' => 'Gestión de Calidad ISO 9001',
                'descripcion' => 'Capacitación en fundamentos de la norma ISO 9001',
                'categoria' => 'Formación en SYSO, Medio Ambiente, Soborno, Calidad',
                'tipo_formacion' => 'Taller',
                'especialidad' => 'Gestión de Proyectos',
                'instructor_email' => 'instructor.demo5@example.invalid',
                'institucion' => 'CONOCER',
                'fecha_inicio' => sprintf('%04d-11-05', $year),
                'fecha_fin' => sprintf('%04d-11-06', $year),
                'horas' => 16,
                'modalidad' => 'Presencial',
                'lugar' => 'Auditorio Principal',
                'estado' => 'faltante',
            ],
            [
                'nombre' => 'Primeros Auxilios y RCP',
                'descripcion' => 'Curso de primeros auxilios y reanimación cardiopulmonar',
                'categoria' => 'Formación en SYSO, Medio Ambiente, Soborno, Calidad',
                'tipo_formacion' => 'Curso',
                'especialidad' => null,
                'instructor_email' => null,
                'institucion' => 'MINED',
                'fecha_inicio' => sprintf('%04d-11-18', $year),
                'fecha_fin' => sprintf('%04d-11-20', $year),
                'horas' => 20,
                'modalidad' => 'Presencial',
                'lugar' => 'Gimnasio',
                'estado' => 'faltante',
            ],
        ];

        foreach ($capacitaciones as $c) {
            $modalidadId = $modalidades[$c['modalidad']] ?? null;
            $instructorId = $c['instructor_email'] ? ($instructores[$c['instructor_email']] ?? null) : null;
            $institucionId = $instituciones[$c['institucion']] ?? null;
            $especialidadId = $c['especialidad'] ? ($especialidades[$c['especialidad']] ?? null) : null;

            Capacitacion::firstOrCreate(
                ['nombre' => $c['nombre']],
                [
                    'descripcion' => $c['descripcion'],
                    'categoria_id' => $categorias[$c['categoria']] ?? null,
                    'tipo_formacion_id' => $tiposFormacion[$c['tipo_formacion']] ?? null,
                    'especialidad_id' => $especialidadId,
                    'instructor_id' => $instructorId,
                    'institucion_id' => $institucionId,
                    'fecha_inicio' => $c['fecha_inicio'],
                    'fecha_fin' => $c['fecha_fin'],
                    'horas' => $c['horas'],
                    'modalidad' => $c['modalidad'],
                    'lugar' => $c['lugar'],
                    'estado' => $c['estado'],
                    'observaciones' => 'Capacitación institucional del ITCHA',
                    'activo' => true,
                ]
            );
        }
    }
}
