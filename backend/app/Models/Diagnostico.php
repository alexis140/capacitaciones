<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasRelationships;

class Diagnostico extends Model
{
    use SoftDeletes, HasRelationships;

    public const GRUPOS = ['Directores, coordinadores y encargados', 'Personal administrativo', 'Personal docente'];

    protected $table = 'diagnosticos';

    protected $fillable = [
        'colaborador_id',
        'area',
        'tema',
        'competencias',
        'duracion_horas',
        'grupo',
        'dirigido_a',
        'categoria_id',
        'prioridad',
        'justificacion',
        'fecha',
        'estado',
        'user_id',
        'envio_id',
    ];

    protected $casts = [
        'fecha' => 'date',
    ];

    public function colaborador()
    {
        return $this->belongsTo(Colaborador::class, 'colaborador_id');
    }

    public function categoria()
    {
        return $this->belongsTo(Categoria::class, 'categoria_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function prioridades(): array
    {
        return ['baja', 'media', 'alta', 'critica'];
    }

    public static function estados(): array
    {
        return ['registrado', 'en_progreso', 'resuelta', 'descartada'];
    }
}
