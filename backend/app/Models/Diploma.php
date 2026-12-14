<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasRelationships;

class Diploma extends Model
{
    use HasRelationships;

    protected $table = 'diplomas';

    protected $fillable = [
        'inscripcion_id',
        'colaborador_id',
        'capacitacion_id',
        'archivo',
        'tipo',
        'fecha_recepcion',
        'observaciones',
    ];

    protected $casts = [
        'fecha_recepcion' => 'date',
    ];

    public function inscripcion()
    {
        return $this->belongsTo(Inscripcion::class, 'inscripcion_id');
    }

    public function colaborador()
    {
        return $this->belongsTo(Colaborador::class, 'colaborador_id');
    }

    public function capacitacion()
    {
        return $this->belongsTo(Capacitacion::class, 'capacitacion_id');
    }
}
