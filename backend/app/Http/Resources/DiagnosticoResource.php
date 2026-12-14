<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DiagnosticoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'colaborador_id' => $this->colaborador_id,
            'colaborador' => $this->whenLoaded('colaborador', fn() => new ColaboradorResource($this->colaborador)),
            'area' => $this->area,
            'competencias' => $this->competencias,
            'duracion_horas' => $this->duracion_horas,
            'grupo' => $this->grupo,
            'dirigido_a' => $this->dirigido_a,
            'tema' => $this->tema,
            'categoria_id' => $this->categoria_id,
            'categoria' => $this->whenLoaded('categoria', fn() => new CategoriaResource($this->categoria)),
            'prioridad' => $this->prioridad,
            'justificacion' => $this->justificacion,
            'fecha' => $this->fecha?->format('Y-m-d'),
            'estado' => $this->estado,
            'user_id' => $this->user_id,
            'envio_id' => $this->envio_id,
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}
