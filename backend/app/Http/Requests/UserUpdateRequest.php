<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Rules\InstitutionalEmail;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $user = $this->route('user');
        $userId = $user instanceof User ? $user->getKey() : $user;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', new InstitutionalEmail(), Rule::unique('users', 'email')->ignore($userId)],
            'password' => ['nullable', 'string', Password::min(8), 'confirmed'],
            'rol' => ['required', 'string', Rule::in(['admin', 'usuario'])],
            'activo' => ['boolean'],
        ];
    }
}
