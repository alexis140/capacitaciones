<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasRelationships;

class Especialidad extends Model
{
    use HasRelationships;

    protected $table = 'especialidades';

    protected $fillable = ['nombre', 'descripcion', 'activo'];

    protected $casts = ['activo' => 'boolean'];

    public function capacitaciones()
    {
        return $this->hasMany(Capacitacion::class, 'especialidad_id');
    }
}
