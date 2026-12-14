<?php

use App\Http\Controllers\DocenteController;
use App\Http\Controllers\AreaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CapacitacionController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\ColaboradorController;
use App\Http\Controllers\DiagnosticoController;
use App\Http\Controllers\DiplomaController;
use App\Http\Controllers\EspecialidadController;
use App\Http\Controllers\EvidenciaController;
use App\Http\Controllers\InscripcionController;
use App\Http\Controllers\InstitucionController;
use App\Http\Controllers\InstructorController;
use App\Http\Controllers\ModalidadController;
use App\Http\Controllers\NotificacionController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\RegistroCapacitacionController;
use App\Http\Controllers\TipoFormacionController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware(['auth:sanctum', \App\Http\Middleware\ActualizarEstadosCapacitacion::class])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    Route::get('/dashboard', DashboardController::class);
    Route::get('/registros-capacitacion', [RegistroCapacitacionController::class, 'index']);
    Route::post('/registros-capacitacion', [RegistroCapacitacionController::class, 'store']);

    Route::prefix('docente')->controller(DocenteController::class)->group(function () {
        Route::get('evidencias', 'evidencias');
        Route::post('evidencias', 'subir');
        Route::post('diplomas', 'subirDiploma');
        Route::post('inscripciones/{inscripcion}/progreso', 'progreso');
        Route::get('diplomas/{diploma}/archivo', 'archivoDiploma');
        Route::get('evidencias/{evidencia}/archivo', 'archivo');
        Route::delete('diplomas/{diploma}', 'eliminarDiploma');
        Route::delete('evidencias/{evidencia}', 'eliminarEvidencia');
        Route::get('necesidades', 'necesidades');
        Route::post('necesidades', 'registrar');
        Route::post('necesidades/envios', 'registrarEnvio');
    });

    Route::apiResource('capacitaciones', CapacitacionController::class)
        ->parameters(['capacitaciones' => 'capacitacion'])
        ->only(['index', 'show'])->middleware('admin');

    // Cada usuario solo puede consultar y actualizar sus propias notificaciones.
    Route::get('notificaciones/no-leidas', [NotificacionController::class, 'noLeidas']);
    Route::post('notificaciones/marcar-todas-leidas', [NotificacionController::class, 'marcarTodasLeidas']);
    Route::post('notificaciones/{notificacion}/leida', [NotificacionController::class, 'marcarLeida']);
    Route::apiResource('notificaciones', NotificacionController::class)
        ->parameters(['notificaciones' => 'notificacion'])
        ->only(['index', 'show', 'destroy']);

    Route::middleware('admin')->group(function () {
        Route::get('/catalogos/capacitacion', function () {
            return response()->json([
                'success' => true,
                'data' => [
                    'categorias' => \App\Models\Categoria::where('activo', true)->get(),
                    'tipos_formacion' => \App\Models\TipoFormacion::where('activo', true)->get(),
                    'especialidades' => \App\Models\Especialidad::where('activo', true)->get(),
                    'instructores' => \App\Models\Instructor::where('activo', true)->get(),
                    'instituciones' => \App\Models\Institucion::where('activo', true)->get(),
                    'modalidades' => \App\Models\Modalidad::all(),
                    'estados_capacitacion' => \App\Models\Capacitacion::estados(),
                ],
            ]);
        });

        Route::get('/catalogos/colaborador', function () {
            return response()->json([
                'success' => true,
                'data' => ['areas' => \App\Models\Area::all()],
            ]);
        });
        Route::get('/catalogos/diagnostico', [DiagnosticoController::class, 'catalogos']);

        Route::apiResource('capacitaciones', CapacitacionController::class)
            ->parameters(['capacitaciones' => 'capacitacion'])
            ->only(['store', 'update', 'destroy']);
        Route::post('capacitaciones/{capacitacion}/activate', [CapacitacionController::class, 'activate']);
        Route::get('capacitaciones/estados/lista', [CapacitacionController::class, 'estados']);

        Route::apiResource('colaboradores', ColaboradorController::class)
            ->parameters(['colaboradores' => 'colaborador']);
        Route::post('colaboradores/{colaborador}/activate', [ColaboradorController::class, 'activate']);

        Route::apiResource('inscripciones', InscripcionController::class)
            ->parameters(['inscripciones' => 'inscripcion']);
        Route::post('inscripciones/{inscripcion}/asistencia', [InscripcionController::class, 'registrarAsistencia']);
        Route::get('capacitaciones/{capacitacion}/inscripciones', [InscripcionController::class, 'historial']);

        Route::apiResource('usuarios', UsuarioController::class)
            ->parameters(['usuarios' => 'user']);
        Route::post('usuarios/{user}/activate', [UsuarioController::class, 'activate']);
        Route::post('usuarios/{user}/reset-password', [UsuarioController::class, 'resetPassword']);
        Route::post('usuarios/{user}/change-rol', [UsuarioController::class, 'changeRol']);

        Route::apiResource('categorias', CategoriaController::class)
            ->parameters(['categorias' => 'categoria']);
        Route::apiResource('tipos-formacion', TipoFormacionController::class)
            ->parameters(['tipos-formacion' => 'tipoFormacion']);
        Route::apiResource('especialidades', EspecialidadController::class)
            ->parameters(['especialidades' => 'especialidad']);
        Route::apiResource('instructores', InstructorController::class)
            ->parameters(['instructores' => 'instructor']);
        Route::apiResource('instituciones', InstitucionController::class)
            ->parameters(['instituciones' => 'institucion']);
        Route::apiResource('modalidades', ModalidadController::class)
            ->parameters(['modalidades' => 'modalidad']);
        Route::apiResource('areas', AreaController::class)
            ->parameters(['areas' => 'area']);

        Route::apiResource('diagnosticos', DiagnosticoController::class)
            ->parameters(['diagnosticos' => 'diagnostico']);
        Route::get('diagnosticos/estadisticas/general', [DiagnosticoController::class, 'estadisticas']);

        Route::apiResource('diplomas', DiplomaController::class)
            ->parameters(['diplomas' => 'diploma']);
        Route::get('diplomas/{diploma}/download', [DiplomaController::class, 'download'])->name('diplomas.download');
        Route::get('capacitaciones-sin-evidencia/diplomas', [DiplomaController::class, 'capacitacionesSinEvidencia']);

        Route::apiResource('evidencias', EvidenciaController::class)
            ->parameters(['evidencias' => 'evidencia'])
            ->only(['index', 'show', 'store', 'destroy']);
        Route::post('evidencias/{evidencia}/archivo', [EvidenciaController::class, 'adjuntarArchivo']);
        Route::get('evidencias/{evidencia}/download', [EvidenciaController::class, 'download'])->name('evidencias.download');
        Route::get('capacitaciones-sin-evidencia/evidencias', [EvidenciaController::class, 'capacitacionesSinEvidencia']);

        Route::post('respaldos/base-de-datos', [\App\Http\Controllers\RespaldoController::class, 'descargar'])->middleware('throttle:2,1');
        Route::get('reportes', [ReporteController::class, 'index']);
        Route::get('reportes/general', [ReporteController::class, 'general']);
        Route::get('reportes/colaboradores', [ReporteController::class, 'colaboradores']);
        Route::get('reportes/colaborador/{colaborador?}', [ReporteController::class, 'porColaborador']);
        Route::get('reportes/categoria', [ReporteController::class, 'porCategoria']);
        Route::get('reportes/instructor', [ReporteController::class, 'porInstructor']);
        Route::get('reportes/tipo-formacion', [ReporteController::class, 'porTipoFormacion']);
        Route::get('reportes/horas', [ReporteController::class, 'horas']);
        Route::get('reportes/diplomas', [ReporteController::class, 'diplomas']);
        Route::get('reportes/faltantes', [ReporteController::class, 'faltantes']);
        Route::get('reportes/en-proceso', [ReporteController::class, 'enProceso']);
        Route::get('reportes/completas', [ReporteController::class, 'completas']);
        Route::get('reportes/exportar/{tipo}', [ReporteController::class, 'exportar']);
    });
});
