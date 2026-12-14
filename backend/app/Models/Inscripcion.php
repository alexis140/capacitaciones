<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasRelationships;

class Inscripcion extends Model
{
    use HasRelationships;

    protected $table = 'inscripciones';

    protected $fillable = [
        'capacitacion_id',
        'colaborador_id',
        'fecha',
        'horas',
        'estado',
        'observaciones',
    ];

    protected $casts = [
        'fecha' => 'date',
        'fecha_finalizacion' => 'date',
        'horas' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (Inscripcion $inscripcion) {
            if ($inscripcion->estado === 'completado' && $inscripcion->isDirty('estado')) {
                $inscripcion->fecha_finalizacion = now('America/El_Salvador')->toDateString();
            } elseif ($inscripcion->estado !== 'completado') {
                $inscripcion->fecha_finalizacion = null;
            }
        });
        static::saved(function (Inscripcion $inscripcion) {
            if ($inscripcion->wasRecentlyCreated || $inscripcion->wasChanged(['estado', 'capacitacion_id'])) {
                Capacitacion::actualizarEstados(array_filter([
                    $inscripcion->capacitacion_id, $inscripcion->getOriginal('capacitacion_id'),
                ]));
            }
        });
        static::deleted(fn (Inscripcion $inscripcion) => Capacitacion::actualizarEstados([$inscripcion->capacitacion_id]));
    }

    public function capacitacion()
    {
        return $this->belongsTo(Capacitacion::class, 'capacitacion_id');
    }

    public function colaborador()
    {
        return $this->belongsTo(Colaborador::class, 'colaborador_id');
    }

    public function asistencias()
    {
        return $this->hasMany(Asistencia::class, 'inscripcion_id');
    }

    public function diplomas()
    {
        return $this->hasMany(Diploma::class, 'inscripcion_id');
    }

    public function evidencias()
    {
        return $this->hasMany(Evidencia::class, 'inscripcion_id');
    }
}
