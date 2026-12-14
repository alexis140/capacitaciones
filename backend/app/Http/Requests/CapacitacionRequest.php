<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\Categoria;

class CapacitacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $yearStart = now()->startOfYear()->toDateString();
        $nextYearStart = now()->addYear()->startOfYear()->toDateString();

        return [
            'nombre' => ['required', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string'],
            'categoria_id' => ['required', Rule::exists('categorias', 'id')->where('activo', true)],
            'area_formacion_detalle' => [
                'nullable',
                Rule::requiredIf(fn () => Categoria::whereKey($this->input('categoria_id'))->value('nombre') === 'Otros'),
                'string',
                'max:255',
            ],
            'tipo_formacion_id' => ['required', 'exists:tipos_formacion,id'],
            'especialidad_id' => ['nullable', 'exists:especialidades,id'],
            'instructor_id' => ['nullable', 'exists:instructores,id'],
            'institucion_id' => ['nullable', 'exists:instituciones,id'],
            'fecha_inicio' => ['required', 'date_format:Y-m-d'],
            'fecha_fin' => ['required', 'date_format:Y-m-d', 'after_or_equal:fecha_inicio'],
            'horas' => ['required', 'integer', 'min:1'],
            'modalidad' => ['required', 'string', 'max:255'],
            'lugar' => ['nullable', 'string', 'max:255'],
            'observaciones' => ['nullable', 'string'],
            'activo' => ['boolean'],
        ];
    }
}
