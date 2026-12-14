<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasRelationships;

class Area extends Model
{
    use HasRelationships;

    protected $table = 'areas';

    protected $fillable = ['nombre', 'descripcion'];

    public function colaboradores()
    {
        return $this->hasMany(Colaborador::class, 'area_id');
    }
}
