<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InscripcionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'capacitacion_id' => $this->capacitacion_id,
            'capacitacion' => $this->whenLoaded('capacitacion', fn() => new CapacitacionResource($this->capacitacion)),
            'colaborador_id' => $this->colaborador_id,
            'colaborador' => $this->whenLoaded('colaborador', fn() => new ColaboradorResource($this->colaborador)),
            'fecha' => $this->fecha?->format('Y-m-d'),
            'fecha_finalizacion' => $this->fecha_finalizacion?->format('Y-m-d'),
            'horas' => $this->horas,
            'estado' => $this->estado,
            'diplomas_count' => $this->whenCounted('diplomas'),
            'evidencias_count' => $this->whenCounted('evidencias'),
            'observaciones' => $this->observaciones,
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}
