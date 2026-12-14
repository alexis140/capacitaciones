<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CapacitacionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'descripcion' => $this->descripcion,
            'categoria_id' => $this->categoria_id,
            'area_formacion_detalle' => $this->area_formacion_detalle,
            'categoria' => $this->whenLoaded('categoria', fn() => new CategoriaResource($this->categoria)),
            'tipo_formacion_id' => $this->tipo_formacion_id,
            'tipo_formacion' => $this->whenLoaded('tipoFormacion', fn() => new TipoFormacionResource($this->tipoFormacion)),
            'especialidad_id' => $this->especialidad_id,
            'especialidad' => $this->whenLoaded('especialidad', fn() => new EspecialidadResource($this->especialidad)),
            'instructor_id' => $this->instructor_id,
            'instructor' => $this->whenLoaded('instructor', fn() => new InstructorResource($this->instructor)),
            'institucion_id' => $this->institucion_id,
            'institucion' => $this->whenLoaded('institucion', fn() => new InstitucionResource($this->institucion)),
            'fecha_inicio' => $this->fecha_inicio?->format('Y-m-d'),
            'fecha_fin' => $this->fecha_fin?->format('Y-m-d'),
            'horas' => $this->horas,
            'modalidad' => $this->modalidad,
            'lugar' => $this->lugar,
            'estado' => $this->estado,
            'observaciones' => $this->observaciones,
            'activo' => $this->activo,
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
            'inscritos_count' => $this->inscripciones_count ?? $this->inscripciones?->count() ?? 0,
        ];
    }
}
