<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserFlowsTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_rejects_non_institutional_email(): void
    {
        $this->postJson('/api/login', [
            'email' => 'persona@gmail.com',
            'password' => 'Password123!',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_user_creation_rejects_non_institutional_email(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/usuarios', [
            'name' => 'Docente de prueba',
            'email' => 'docente@gmail.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'rol' => 'usuario',
            'activo' => true,
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_instructor_creation_rejects_non_institutional_email(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/instructores', [
            'nombre' => 'Docente',
            'apellidos' => 'De prueba',
            'email' => 'docente@gmail.com',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->postJson('/api/instructores', [
            'nombre' => 'Docente',
            'apellidos' => 'De prueba',
            'email' => 'docente@itcha.edu.sv',
        ])->assertCreated();
    }

    public function test_user_can_keep_email_and_update_password(): void
    {
        $this->actingAsAdmin();

        $user = User::create([
            'name' => 'Docente de prueba',
            'email' => 'docente@itcha.edu.sv',
            'password' => 'OldPassword123!',
            'rol' => 'usuario',
            'activo' => true,
        ]);

        $this->putJson('/api/usuarios/'.$user->id, [
            'name' => 'Docente actualizado',
            'email' => $user->email,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
            'rol' => 'usuario',
            'activo' => true,
        ])->assertOk();

        $this->assertSame('Docente actualizado', $user->fresh()->name);
        $this->assertTrue(Hash::check('NewPassword123!', $user->fresh()->password));
    }

    public function test_user_update_without_password_keeps_current_password(): void
    {
        $this->actingAsAdmin();

        $user = User::create([
            'name' => 'Docente de prueba',
            'email' => 'docente@itcha.edu.sv',
            'password' => 'OldPassword123!',
            'rol' => 'usuario',
            'activo' => true,
        ]);

        $this->putJson('/api/usuarios/'.$user->id, [
            'name' => 'Docente sin cambio de contraseña',
            'email' => $user->email,
            'rol' => 'usuario',
            'activo' => true,
        ])->assertOk();

        $this->assertTrue(Hash::check('OldPassword123!', $user->fresh()->password));
    }

    public function test_user_update_rejects_gmail_address(): void
    {
        $this->actingAsAdmin();

        $user = User::create([
            'name' => 'Docente de prueba',
            'email' => 'docente@itcha.edu.sv',
            'password' => 'Password123!',
            'rol' => 'usuario',
            'activo' => true,
        ]);

        $this->putJson('/api/usuarios/'.$user->id, [
            'name' => $user->name,
            'email' => 'docente@gmail.com',
            'rol' => 'usuario',
            'activo' => true,
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    private function actingAsAdmin(): User
    {
        $admin = User::create([
            'name' => 'Administrador de prueba',
            'email' => 'admin@itcha.edu.sv',
            'password' => 'Password123!',
            'rol' => 'admin',
            'activo' => true,
        ]);

        Sanctum::actingAs($admin);

        return $admin;
    }
}
