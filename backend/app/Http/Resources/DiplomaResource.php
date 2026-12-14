<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DiplomaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'inscripcion_id' => $this->inscripcion_id,
            'colaborador_id' => $this->colaborador_id,
            'colaborador' => $this->whenLoaded('colaborador', fn() => new ColaboradorResource($this->colaborador)),
            'capacitacion_id' => $this->capacitacion_id,
            'capacitacion' => $this->whenLoaded('capacitacion', fn() => new CapacitacionResource($this->capacitacion)),
            'archivo' => $this->archivo,
            'url' => $this->archivo ? route('diplomas.download', $this->id) : null,
            'tipo' => $this->tipo,
            'fecha_recepcion' => $this->fecha_recepcion?->format('Y-m-d'),
            'observaciones' => $this->observaciones,
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}
