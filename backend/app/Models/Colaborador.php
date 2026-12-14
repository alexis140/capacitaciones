<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasRelationships;

class Colaborador extends Model
{
    use SoftDeletes, HasRelationships;

    protected $table = 'colaboradores';

    protected $fillable = [
        'usuario_id',
        'nombre',
        'apellidos',
        'correo',
        'telefono',
        'cargo',
        'area',
        'carrera_departamento',
        'estado',
        'foto',
        'area_id',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    public function usuario() { return $this->belongsTo(User::class, 'usuario_id'); }
    public function area()
    {
        return $this->belongsTo(Area::class, 'area_id');
    }

    public function inscripciones()
    {
        return $this->hasMany(Inscripcion::class, 'colaborador_id');
    }

    public function capacitaciones()
    {
        return $this->belongsToMany(Capacitacion::class, 'inscripciones', 'colaborador_id', 'capacitacion_id')
            ->withPivot(['fecha', 'horas', 'estado', 'observaciones'])
            ->withTimestamps();
    }

    public function diplomas()
    {
        return $this->hasMany(Diploma::class, 'colaborador_id');
    }

    public function evidencias()
    {
        return $this->hasMany(Evidencia::class, 'colaborador_id');
    }

    public function diagnosticos()
    {
        return $this->hasMany(Diagnostico::class, 'colaborador_id');
    }

    public function asistencias()
    {
        return $this->hasMany(Asistencia::class, 'colaborador_id');
    }

    public function getNombreCompletoAttribute()
    {
        return $this->nombre . ' ' . $this->apellidos;
    }

    public function getTotalHorasAttribute()
    {
        return $this->inscripciones()->sum('horas');
    }

    public function scopeActivo($query)
    {
        return $query->where('activo', true);
    }
}
