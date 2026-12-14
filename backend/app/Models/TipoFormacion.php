<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasRelationships;

class TipoFormacion extends Model
{
    use HasRelationships;

    protected $table = 'tipos_formacion';

    protected $fillable = ['nombre', 'descripcion', 'activo'];

    protected $casts = ['activo' => 'boolean'];

    public function capacitaciones()
    {
        return $this->hasMany(Capacitacion::class, 'tipo_formacion_id');
    }
}
