<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegistroCapacitacion extends Model
{
    protected $table = 'registros_capacitacion';

    protected $fillable = ['user_id', 'nombre_colaborador', 'capacitacion', 'fecha', 'horas'];

    protected $casts = ['fecha' => 'date:Y-m-d', 'horas' => 'decimal:2'];
}
