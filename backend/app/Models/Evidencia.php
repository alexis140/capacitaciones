<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasRelationships;

class Evidencia extends Model
{
    use HasRelationships;

    protected $table = 'evidencias';

    protected $fillable = [
        'inscripcion_id',
        'colaborador_id',
        'capacitacion_id',
        'archivo',
        'tipo',
        'descripcion',
        'fecha_subida',
    ];

    protected $casts = [
        'fecha_subida' => 'date',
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
