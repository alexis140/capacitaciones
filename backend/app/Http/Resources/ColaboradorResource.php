<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ColaboradorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'usuario_id' => $this->usuario_id,
            'nombre' => $this->nombre,
            'apellidos' => $this->apellidos,
            'nombre_completo' => $this->nombre_completo,
            'correo' => $this->correo,
            'telefono' => $this->telefono,
            'cargo' => $this->cargo,
            'area' => ($this->relationLoaded('area') ? $this->getRelation('area')?->nombre : null)
                ?? $this->getAttribute('area'),
            'carrera_departamento' => $this->carrera_departamento,
            'estado' => $this->estado,
            'foto' => $this->foto,
            'area_id' => $this->area_id,
            'activo' => $this->activo,
            'total_horas' => $this->total_horas,
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
            'capacitaciones_count' => $this->capacitaciones?->count() ?? $this->inscripciones_count ?? 0,
            'diplomas_count' => $this->diplomas?->count() ?? 0,
            'evidencias_count' => $this->evidencias?->count() ?? 0,
        ];
    }
}
