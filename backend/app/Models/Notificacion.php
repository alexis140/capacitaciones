<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasRelationships;

class Notificacion extends Model
{
    use HasRelationships;

    protected $table = 'notificaciones';

    protected $fillable = [
        'user_id',
        'titulo',
        'mensaje',
        'tipo',
        'ruta',
        'leida',
        'notificable_type',
        'notificable_id',
        'leida_at',
    ];

    protected $casts = [
        'leida' => 'boolean',
        'leida_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function notificable()
    {
        return $this->morphTo();
    }

    public static function tipos(): array
    {
        return [
            'capacitacion_proxima', 'diploma_pendiente', 'evidencia_pendiente',
            'capacitacion_iniciada', 'horas_registradas', 'capacitacion_completada',
            'evidencia_subida', 'diploma_subido', 'capacitacion_registrada', 'necesidad_registrada',
        ];
    }

    public static function crear(string $titulo, string $mensaje, string $tipo, ?string $ruta = null, ?Model $notificable = null, ?int $userId = null): self
    {
        return self::create([
            'user_id' => $userId ?? auth()->id() ?? 1,
            'titulo' => $titulo,
            'mensaje' => $mensaje,
            'tipo' => $tipo,
            'ruta' => $ruta,
            'leida' => false,
            'notificable_type' => $notificable ? get_class($notificable) : null,
            'notificable_id' => $notificable ? $notificable->id : null,
        ]);
    }

    public static function avisarAdministradores(string $titulo, string $mensaje, string $tipo, string $ruta, Model $registro): void
    {
        foreach (User::where('rol', 'admin')->where('activo', true)->pluck('id') as $adminId) {
            self::crear($titulo, $mensaje, $tipo, $ruta, $registro, $adminId);
        }
    }

    public function scopeNoLeidas($query)
    {
        return $query->where('leida', false);
    }

    public function scopeLeidas($query)
    {
        return $query->where('leida', true);
    }
}
