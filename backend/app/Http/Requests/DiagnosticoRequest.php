<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DiagnosticoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'colaborador_id' => ['nullable', 'exists:colaboradores,id'],
            'area' => ['nullable', 'string', 'max:255'],
            'competencias' => ['nullable','string','max:3000'],
            'duracion_horas' => ['nullable','numeric','min:0.01','max:99999.99','decimal:0,2'],
            'grupo' => ['nullable', Rule::in(\App\Models\Diagnostico::GRUPOS)],
            'dirigido_a' => ['nullable','string','max:255'],
            'tema' => ['required', 'string', 'max:255'],
            'categoria_id' => ['nullable', 'exists:categorias,id'],
            'prioridad' => ['required', Rule::in(['baja', 'media', 'alta', 'critica'])],
            'justificacion' => ['nullable', 'string'],
            'fecha' => ['required', 'date'],
            'estado' => ['nullable', Rule::in(['registrado', 'en_progreso', 'resuelta', 'descartada'])],
            'user_id' => ['nullable', 'exists:users,id'],
        ];
    }
}
