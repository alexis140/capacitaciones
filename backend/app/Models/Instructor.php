<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasRelationships;

class Instructor extends Model
{
    use HasRelationships;

    protected $table = 'instructores';

    protected $fillable = ['nombre', 'apellidos', 'email', 'telefono', 'especialidad', 'activo'];

    protected $casts = ['activo' => 'boolean'];

    public function capacitaciones()
    {
        return $this->hasMany(Capacitacion::class, 'instructor_id');
    }

    public function getNombreCompletoAttribute()
    {
        return $this->nombre . ' ' . $this->apellidos;
    }
}
