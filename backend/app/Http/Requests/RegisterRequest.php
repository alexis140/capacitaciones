<?php

namespace App\Http\Requests;

use App\Rules\InstitutionalEmail;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', new InstitutionalEmail(), 'unique:users,email'],
            'password' => ['required', 'string', Password::min(8), 'confirmed'],
            'rol' => ['required', 'string', Rule::in(['admin', 'usuario'])],
            'activo' => ['boolean'],
        ];
    }
}
