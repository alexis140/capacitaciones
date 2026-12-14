<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasRelationships;
use Illuminate\Support\Facades\DB;

class Capacitacion extends Model
{
    use SoftDeletes, HasRelationships;

    protected $table = 'capacitaciones';

    protected $fillable = [
        'nombre',
        'descripcion',
        'categoria_id',
        'area_formacion_detalle',
        'tipo_formacion_id',
        'especialidad_id',
        'instructor_id',
        'institucion_id',
        'fecha_inicio',
        'fecha_fin',
        'horas',
        'modalidad',
        'lugar',
        'estado',
        'observaciones',
        'activo',
    ];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
        'horas' => 'integer',
        'activo' => 'boolean',
    ];

    public function scopeDuranteAnio($query, int $year)
    {
        return $query->whereDate('fecha_inicio','<=',$year.'-12-31')->whereDate('fecha_fin','>=',$year.'-01-01');
    }

    public function categoria()
    {
        return $this->belongsTo(Categoria::class, 'categoria_id');
    }

    public function tipoFormacion()
    {
        return $this->belongsTo(TipoFormacion::class, 'tipo_formacion_id');
    }

    public function especialidad()
    {
        return $this->belongsTo(Especialidad::class, 'especialidad_id');
    }

    public function instructor()
    {
        return $this->belongsTo(Instructor::class, 'instructor_id');
    }

    public function institucion()
    {
        return $this->belongsTo(Institucion::class, 'institucion_id');
    }

    public function inscripciones()
    {
        return $this->hasMany(Inscripcion::class, 'capacitacion_id');
    }

    public function colaboradores()
    {
        return $this->belongsToMany(Colaborador::class, 'inscripciones', 'capacitacion_id', 'colaborador_id')
            ->withPivot(['fecha', 'horas', 'estado', 'observaciones'])
            ->withTimestamps();
    }

    public function diplomas()
    {
        return $this->hasMany(Diploma::class, 'capacitacion_id');
    }

    public function evidencias()
    {
        return $this->hasMany(Evidencia::class, 'capacitacion_id');
    }

    public function scopeActivo($query)
    {
        return $query->where('activo', true);
    }

    protected static function booted(): void
    {
        static::saved(function (Capacitacion $capacitacion) {
            if ($capacitacion->wasRecentlyCreated || $capacitacion->wasChanged(['fecha_inicio', 'fecha_fin', 'estado'])) {
                static::actualizarEstados([$capacitacion->id]);
                $capacitacion->estado = static::query()->whereKey($capacitacion->id)->value('estado');
            }
        });
    }

    public static function actualizarEstados(?array $ids = null): void
    {
        $inscritos = "SELECT 1 FROM inscripciones WHERE inscripciones.capacitacion_id = capacitaciones.id AND inscripciones.estado <> 'cancelado'";
        $estado = "
            CASE
                WHEN EXISTS ($inscritos) THEN
                    CASE
                        WHEN NOT EXISTS ($inscritos AND inscripciones.estado <> 'completado') THEN 'completo'
                        WHEN EXISTS ($inscritos AND inscripciones.estado IN ('asistiendo', 'completado')) THEN 'en_proceso'
                        ELSE 'en_espera'
                    END
                ELSE 'en_espera'
            END";

        $query = static::query()->when($ids !== null, fn ($q) => $q->whereKey($ids));
        $query->whereRaw("estado <> ($estado)")
            ->update(['estado' => DB::raw($estado)]);
    }

    public static function estados(): array
    {
        return ['faltante', 'en_espera', 'en_proceso', 'completo'];
    }
}
