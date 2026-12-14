<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'rol',
        'activo',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'activo' => 'boolean',
        ];
    }

    public function colaborador() { return $this->hasOne(Colaborador::class, 'usuario_id'); }
    public function notificaciones()
    {
        return $this->hasMany(Notificacion::class, 'user_id');
    }

    public function diagnosticos()
    {
        return $this->hasMany(Diagnostico::class, 'user_id');
    }

    public function isAdmin(): bool
    {
        return $this->rol === 'admin';
    }
}
