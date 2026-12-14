<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasRelationships;

class Categoria extends Model
{
    use HasRelationships;

    protected $table = 'categorias';

    protected $fillable = ['nombre', 'descripcion', 'activo'];

    protected $casts = ['activo' => 'boolean'];

    public function capacitaciones()
    {
        return $this->hasMany(Capacitacion::class, 'categoria_id');
    }

    public function diagnosticos()
    {
        return $this->hasMany(Diagnostico::class, 'categoria_id');
    }
}
