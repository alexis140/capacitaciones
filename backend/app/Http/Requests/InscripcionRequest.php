<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InscripcionRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        // An empty optional field must not become NULL in a non-nullable column.
        $this->merge(['horas' => $this->input('horas') ?? 0]);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $yearStart = now()->startOfYear()->toDateString();
        $nextYearStart = now()->addYear()->startOfYear()->toDateString();

        return [
            'capacitacion_id' => ['required', 'exists:capacitaciones,id'],
            'colaborador_id' => ['required', 'exists:colaboradores,id'],
            'fecha' => ['nullable', 'date_format:Y-m-d', "after_or_equal:$yearStart", "before:$nextYearStart"],
            'horas' => ['nullable', 'integer', 'min:0'],
            'observaciones' => ['nullable', 'string'],
        ];
    }
}
