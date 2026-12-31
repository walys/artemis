<?php

namespace App\Http\Requests\Master\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;

class UpdatePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('master') !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.required' => __('Informe a senha atual.'),
            'password.required' => __('Informe a nova senha.'),
            'password.min' => __('A nova senha deve ter no mínimo 8 caracteres.'),
            'password.confirmed' => __('A confirmação da senha não confere.'),
        ];
    }

    /**
     * Valida a senha atual depois das regras básicas.
     * Mantém o mesmo formato de erro 422 que o controller devolvia.
     */
    public function after(): array
    {
        return [
            function ($validator) {
                $master = $this->user('master');

                if (! $master || ! Hash::check((string) $this->input('current_password'), $master->password)) {
                    $validator->errors()->add(
                        'current_password',
                        __('A senha atual está incorreta.')
                    );
                }
            },
        ];
    }
}