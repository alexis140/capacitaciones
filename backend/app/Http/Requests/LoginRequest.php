<?php

namespace App\Http\Requests;

use App\Rules\InstitutionalEmail;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', new InstitutionalEmail()],
            'password' => ['required', 'string'],
        ];
    }
}
