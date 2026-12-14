<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ColaboradorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:255'],
            'apellidos' => ['required', 'string', 'max:255'],
            'correo' => [
                'required',
                'string',
                'email', new \App\Rules\InstitutionalEmail(),
                'max:191',
                Rule::unique('colaboradores', 'correo')->ignore($this->route('colaborador')),
            ],
            'telefono' => ['nullable', 'string', 'max:50'],
            'cargo' => ['nullable', 'string', 'max:255'],
            'area' => ['nullable', 'string', 'max:255'],
            'carrera_departamento' => ['nullable', 'string', 'max:255'],
            'estado' => ['required', Rule::in(['activo', 'inactivo'])],
            'foto' => ['nullable', 'string', 'max:255'],
            'area_id' => ['nullable', 'exists:areas,id'],
            'activo' => ['boolean'],
        ];
    }
}
