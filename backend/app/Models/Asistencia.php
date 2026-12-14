<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasRelationships;

class Asistencia extends Model
{
    use HasRelationships;

    protected $table = 'asistencias';

    protected $fillable = [
        'inscripcion_id',
        'colaborador_id',
        'fecha',
        'horas',
        'estado',
        'observaciones',
    ];

    protected $casts = [
        'fecha' => 'date',
        'horas' => 'integer',
    ];

    public function inscripcion()
    {
        return $this->belongsTo(Inscripcion::class, 'inscripcion_id');
    }

    public function colaborador()
    {
        return $this->belongsTo(Colaborador::class, 'colaborador_id');
    }
}
