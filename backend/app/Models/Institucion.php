<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasRelationships;

class Institucion extends Model
{
    use HasRelationships;

    protected $table = 'instituciones';

    protected $fillable = ['nombre', 'email', 'telefono', 'direccion', 'activo'];

    protected $casts = ['activo' => 'boolean'];

    public function capacitaciones()
    {
        return $this->hasMany(Capacitacion::class, 'institucion_id');
    }
}
