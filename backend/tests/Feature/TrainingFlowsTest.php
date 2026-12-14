<?php

namespace Tests\Feature;

use App\Models\{User, Categoria, TipoFormacion, Colaborador, Capacitacion, Inscripcion};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TrainingFlowsTest extends TestCase
{
    use RefreshDatabase;

    private function login(string $rol = 'admin'): User
    {
        $user = User::factory()->create(['rol' => $rol, 'activo' => true]);
        Sanctum::actingAs($user);
        return $user;
    }

    private function training(array $extra = []): array
    {
        return array_merge([
            'nombre' => 'Formación docente',
            'categoria_id' => Categoria::create(['nombre' => 'Tecnología', 'activo' => true])->id,
            'tipo_formacion_id' => TipoFormacion::create(['nombre' => 'Taller', 'activo' => true])->id,
            'area_formacion_detalle' => '', 'especialidad_id' => '', 'instructor_id' => '', 'institucion_id' => '',
            'fecha_inicio' => now()->format('Y-m-d'), 'fecha_fin' => now()->format('Y-m-d'),
            'horas' => 8, 'modalidad' => 'Presencial', 'estado' => 'en_espera', 'activo' => true,
        ], $extra);
    }

    public function test_admin_can_create_edit_list_and_deactivate_training(): void
    {
        $this->login();
        $payload = $this->training();
        $id = $this->postJson('/api/capacitaciones', $payload)->assertCreated()->json('data.id');
        $this->assertDatabaseHas('capacitaciones', ['id' => $id, 'nombre' => $payload['nombre']]);
        $this->getJson('/api/capacitaciones')->assertOk()->assertJsonFragment(['id' => $id]);
        $this->putJson('/api/capacitaciones/'.$id, array_merge($payload, ['nombre' => 'Actualizada']))->assertOk();
        $this->deleteJson('/api/capacitaciones/'.$id)->assertOk();
        $this->postJson('/api/capacitaciones/'.$id.'/activate')->assertOk();
    }

    public function test_calendar_does_not_start_or_complete_training(): void
    {
        $this->login();
        $today = now('America/El_Salvador')->startOfDay();
        $this->travelTo($today->copy()->setTime(12, 0));
        $start = $today->copy()->addDay()->toDateString();
        $payload = $this->training(['fecha_inicio' => $start, 'fecha_fin' => $start]);
        unset($payload['estado']);
        $id = $this->postJson('/api/capacitaciones', $payload)->assertCreated()
            ->assertJsonPath('data.estado', 'en_espera')->json('data.id');

        $this->travel(1)->day();
        $this->getJson('/api/capacitaciones/'.$id)->assertOk()->assertJsonPath('data.estado', 'en_espera');
        $this->travel(1)->day();
        $this->getJson('/api/capacitaciones/'.$id)->assertOk()->assertJsonPath('data.estado', 'en_espera');
        $this->travelBack();
    }

    public function test_database_backup_is_an_admin_only_download(): void
    {
        $this->login('usuario');
        $this->postJson('/api/respaldos/base-de-datos')->assertForbidden();

        $this->login();
        $this->mock(\App\Services\RespaldoBaseDatos::class, function ($mock) {
            $mock->shouldReceive('generar')->once()->withArgs(function ($path, $timeout) {
                return $timeout === 45 && is_file($path);
            })->andReturnUsing(function ($path) {
                file_put_contents($path, 'PGDMP');
                return 'dump';
            });
        });
        $response = $this->post('/api/respaldos/base-de-datos')->assertOk()->assertDownload();
        $path = $response->baseResponse->getFile()->getPathname();
        try {
            $this->assertSame('PGDMP', file_get_contents($path));
        } finally {
            unlink($path);
        }
    }

    public function test_training_waits_for_all_non_cancelled_registrations(): void
    {
        $this->login();
        $id = $this->postJson('/api/capacitaciones', $this->training())
            ->assertCreated()->json('data.id');
        $registrations = collect(['pendiente', 'pendiente', 'cancelado'])->map(function ($status, $index) use ($id) {
            $person = Colaborador::create([
                'nombre' => 'Ana', 'apellidos' => 'Prueba',
                'correo' => "ana$index@itcha.edu.sv",
            ]);
            return Inscripcion::create([
                'capacitacion_id' => $id, 'colaborador_id' => $person->id,
                'estado' => $status,
            ]);
        });
        $this->assertDatabaseHas('capacitaciones', ['id' => $id, 'estado' => 'en_espera']);
        $registrations[0]->update(['estado' => 'completado']);
        $this->assertDatabaseHas('capacitaciones', ['id' => $id, 'estado' => 'en_proceso']);
        $registrations[1]->update(['estado' => 'completado']);
        $this->assertDatabaseHas('capacitaciones', ['id' => $id, 'estado' => 'completo']);
    }

    public function test_other_area_requires_details(): void
    {
        $this->login();
        $payload = $this->training();
        $payload['categoria_id'] = Categoria::firstOrCreate(['nombre' => 'Otros'], ['activo' => true])->id;
        $this->postJson('/api/capacitaciones', $payload)->assertUnprocessable()->assertJsonValidationErrors('area_formacion_detalle');
    }

    public function test_registration_with_empty_hours_saves_and_rejects_duplicates(): void
    {
        $this->login();
        $trainingId = $this->postJson('/api/capacitaciones', $this->training())->assertCreated()->json('data.id');
        $person = Colaborador::create(['nombre' => 'Ana', 'apellidos' => 'Prueba', 'correo' => 'ana@itcha.edu.sv']);
        $payload = ['capacitacion_id' => $trainingId, 'colaborador_id' => $person->id, 'horas' => '', 'fecha' => '', 'estado' => 'pendiente'];
        $id = $this->postJson('/api/inscripciones', $payload)->assertCreated()->json('data.id');
        $this->assertDatabaseHas('inscripciones', ['id' => $id, 'horas' => 0]);
        $this->postJson('/api/inscripciones', $payload)->assertStatus(409);
        $this->putJson('/api/inscripciones/'.$id, $payload)->assertOk();
        $this->putJson('/api/inscripciones/'.$id, array_replace($payload, ['horas' => 8]))
            ->assertOk()->assertJsonPath('data.estado', 'pendiente');
        $this->postJson('/api/inscripciones/'.$id.'/asistencia', ['fecha' => now()->format('Y-m-d'), 'horas' => 8, 'estado' => 'ausente'])->assertOk();
        $this->assertDatabaseHas('inscripciones', ['id' => $id, 'horas' => 0, 'estado' => 'pendiente']);
        $this->postJson('/api/inscripciones/'.$id.'/asistencia', ['fecha' => now()->format('Y-m-d'), 'horas' => 8, 'estado' => 'presente'])->assertOk();
        $this->assertDatabaseHas('inscripciones', ['id' => $id, 'horas' => 8, 'estado' => 'pendiente', 'fecha_finalizacion' => null]);
        $this->assertDatabaseHas('capacitaciones', ['id' => $trainingId, 'estado' => 'en_espera']);
        $this->deleteJson('/api/inscripciones/'.$id)->assertOk();
    }

    public function test_collaborator_cannot_access_admin_endpoints_and_only_sees_own_dashboard(): void
    {
        $this->login();
        $id = $this->postJson('/api/capacitaciones', $this->training())->assertCreated()->json('data.id');
        $user = $this->login('usuario');
        $person = Colaborador::create(['nombre' => 'Ana', 'apellidos' => 'Prueba', 'correo' => $user->email, 'usuario_id'=>$user->id, 'activo' => true]);
        $other = Colaborador::create(['nombre' => 'Otro', 'apellidos' => 'Docente', 'correo' => 'otro@itcha.edu.sv', 'activo' => true]);
        foreach ([$person, $other] as $p) Inscripcion::create(['capacitacion_id' => $id, 'colaborador_id' => $p->id, 'estado' => 'pendiente', 'horas' => 0]);
        foreach (['usuarios', 'colaboradores', 'inscripciones', 'reportes', 'diagnosticos', 'diplomas', 'evidencias', 'catalogos/capacitacion'] as $path) {
            $this->getJson('/api/'.$path)->assertForbidden();
        }
        $this->postJson('/api/capacitaciones', [])->assertForbidden();
        $this->putJson('/api/capacitaciones/'.$id, [])->assertForbidden();
        $this->deleteJson('/api/capacitaciones/'.$id)->assertForbidden();
        $this->getJson('/api/dashboard')->assertOk()->assertJsonPath('data.resumen.inscripciones', 1)
            ->assertJsonMissingPath('data.horas_por_area')->assertJsonMissingPath('data.estadisticas');
        $this->getJson('/api/capacitaciones')->assertForbidden();
    }

    public function test_admin_modules_are_available(): void
    {
        $this->login();
        foreach (['dashboard', 'usuarios', 'colaboradores', 'inscripciones', 'reportes', 'reportes/general', 'diagnosticos', 'diplomas', 'evidencias', 'catalogos/capacitacion', 'catalogos/colaborador', 'catalogos/diagnostico', 'notificaciones'] as $path) {
            $this->getJson('/api/'.$path)->assertOk();
        }
    }

    public function test_document_lifecycle_and_report_exports(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $admin=$this->login();
        $id=$this->postJson('/api/capacitaciones',$this->training())->assertCreated()->json('data.id');
        $user=$this->login('usuario');
        $person=Colaborador::create(['nombre'=>'Ana','apellidos'=>'Prueba','correo'=>$user->email,'usuario_id'=>$user->id,'activo'=>true]);
        Sanctum::actingAs($admin);
        $inscripcionId = $this->postJson('/api/inscripciones', [
            'capacitacion_id' => $id, 'colaborador_id' => $person->id, 'estado' => 'pendiente',
        ])->assertCreated()->assertJsonPath('data.estado', 'pendiente')->json('data.id');
        $this->assertDatabaseHas('capacitaciones', ['id' => $id, 'estado' => 'en_espera']);
        $i = Inscripcion::findOrFail($inscripcionId);
        Sanctum::actingAs($user);
        $this->getJson('/api/dashboard')->assertOk()->assertJsonPath('data.resumen.en_espera', 1);
        $this->getJson('/api/notificaciones')->assertOk()->assertJsonFragment(['titulo' => 'Inscripción registrada']);
        $base='/api/docente/inscripciones/'.$i->id.'/progreso';
        $file=fn()=>\Illuminate\Http\UploadedFile::fake()->create('prueba.pdf',10,'application/pdf');
        $this->post('/api/docente/evidencias',['inscripcion_id'=>$i->id,'archivo'=>$file()],['Accept'=>'application/json'])->assertNotFound();
        $this->postJson($base, ['accion' => 'iniciar'])->assertOk()->assertJsonPath('data.estado', 'asistiendo');
        $this->assertDatabaseHas('capacitaciones', ['id' => $id, 'estado' => 'en_proceso']);
        $this->getJson('/api/dashboard')->assertOk()->assertJsonPath('data.resumen.en_proceso', 1);
        $this->postJson($base, ['accion' => 'registrar_horas', 'horas' => 9])->assertUnprocessable();
        $this->postJson($base, ['accion' => 'registrar_horas', 'horas' => 4])
            ->assertOk()->assertJsonPath('data.horas', 4);
        $this->getJson('/api/dashboard')->assertOk()->assertJsonPath('data.mis_capacitaciones.0.horas', 4);
        $legacy = $i->evidencias()->create([
            'colaborador_id' => $person->id,
            'capacitacion_id' => $id,
            'archivo' => 'evidencias/placeholder.pdf',
        ]);
        $this->getJson('/api/dashboard')->assertOk()->assertJsonPath('data.mis_capacitaciones.0.evidencias', 0);
        $this->postJson($base,['accion'=>'finalizar'])->assertUnprocessable();
        $legacy->delete();
        $this->post('/api/docente/diplomas',['inscripcion_id'=>$i->id,'archivo'=>$file()],['Accept'=>'application/json'])->assertNotFound();
        $e=$this->post('/api/docente/evidencias',['inscripcion_id'=>$i->id,'archivo'=>$file()],['Accept'=>'application/json'])->assertCreated()->json('data.id');
        $this->postJson($base, ['accion' => 'finalizar'])
            ->assertOk()->assertJsonPath('data.estado', 'completado')->assertJsonPath('data.horas', 8);
        $this->assertDatabaseHas('capacitaciones', ['id' => $id, 'estado' => 'completo']);
        $this->postJson($base, ['accion' => 'finalizar'])->assertOk();
        $replacement = $this->post('/api/docente/evidencias', [
            'inscripcion_id' => $i->id, 'archivo' => $file(),
        ], ['Accept' => 'application/json'])->assertCreated()->json('data.id');
        $this->deleteJson('/api/docente/evidencias/'.$replacement)->assertOk();
        $d=$this->post('/api/docente/diplomas',['inscripcion_id'=>$i->id,'archivo'=>$file()],['Accept'=>'application/json'])->assertCreated()->json('data.id');
        $this->get('/api/docente/evidencias/'.$e.'/archivo')->assertOk();
        $this->get('/api/docente/diplomas/'.$d.'/archivo')->assertOk();
        $attachment = '/api/evidencias/'.$e.'/archivo';
        $this->post($attachment, ['archivo' => $file()], ['Accept' => 'application/json'])->assertForbidden();
        $this->getJson('/api/dashboard')->assertOk()
            ->assertJsonPath('data.resumen.completadas', 1)
            ->assertJsonPath('data.mis_capacitaciones.0.fecha_finalizacion', now('America/El_Salvador')->toDateString())
            ->assertJsonPath('data.mis_capacitaciones.0.evidencias', 1)
            ->assertJsonPath('data.mis_capacitaciones.0.diplomas', 1);
        $this->assertDatabaseHas('diplomas', ['id' => $d, 'inscripcion_id' => $i->id]);
        $this->assertDatabaseHas('evidencias', ['id' => $e, 'inscripcion_id' => $i->id]);
        Sanctum::actingAs($admin);
        $this->getJson('/api/inscripciones?capacitacion_id='.$id)->assertOk()
            ->assertJsonPath('data.0.estado', 'completado')
            ->assertJsonPath('data.0.evidencias_count', 1)
            ->assertJsonPath('data.0.diplomas_count', 1);
        $this->getJson('/api/notificaciones')->assertOk()->assertJsonFragment(['tipo' => 'capacitacion_completada']);
        $this->assertDatabaseCount('notificaciones', 2);
        $evidence = \App\Models\Evidencia::findOrFail($e);
        $previous = $evidence->archivo;
        $evidence->update(['archivo' => 'evidencias/placeholder.pdf']);
        $this->get('/api/evidencias/'.$e.'/download')->assertNotFound();
        $restored = $this->post($attachment, ['archivo' => $file()], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('data.id', $e)->json('data.archivo');
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists([$previous, $restored]);
        $this->get('/api/evidencias/'.$e.'/download')->assertOk();
        $this->getJson('/api/evidencias')->assertOk();
        $this->getJson('/api/diplomas')->assertOk();
        [, $headers, $rows] = app(\App\Services\ReporteExportService::class)
            ->make('general', \Illuminate\Http\Request::create('/'));
        $this->assertSame('Fecha de realización', $headers[3]);
        $this->assertSame(now('America/El_Salvador')->format('d/m/Y'), $rows[0][3]);
        $this->assertSame(8, $rows[0][4]);
        $this->assertSame(1, count($rows));
        $response = $this->get('/api/reportes/exportar/general?formato=xlsx')->assertOk();
        $path = tempnam(sys_get_temp_dir(), 'report-test-');
        file_put_contents($path, $response->getContent());
        $zip = new \ZipArchive;
        try {
            $this->assertTrue($zip->open($path));
            $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
            $this->assertNotFalse(simplexml_load_string($sheet));
            $this->assertStringContainsString('ref="A1:E1"', $sheet);
            $this->assertStringNotContainsString('r="A4"', $sheet);
            $this->assertStringContainsString('Fecha de realización', $sheet);
            $this->assertStringContainsString($rows[0][3], $sheet);
            $zip->close();
        } finally {
            unlink($path);
        }
        foreach (['general', 'colaborador', 'categoria', 'instructor', 'tipo_formacion', 'horas', 'diplomas', 'faltantes', 'en_proceso', 'completas'] as $type) {
            $route = str_replace('_', '-', $type);
            $path = $route === 'colaborador' ? $route.'/'.$person->id : $route;
            $this->getJson('/api/reportes/'.$path)->assertOk();
            foreach (['pdf', 'xlsx'] as $format) {
                $response=$this->get('/api/reportes/exportar/'.$type.'?formato='.$format.'&colaborador_id='.$person->id);
                $response->assertOk();
                $this->assertStringStartsWith($format==='pdf'?'%PDF':'PK',$response->getContent());
            }
        }
    }
}
