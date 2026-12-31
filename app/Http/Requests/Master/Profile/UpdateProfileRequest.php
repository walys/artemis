<?php

namespace App\Http\Requests\Master\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    /**
     * O Master autenticado pode atualizar o próprio perfil.
     * A rota já está sob o guard 'master'; aqui só garantimos o vínculo.
     */
    public function authorize(): bool
    {
        return $this->user('master') !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $masterId = $this->user('master')?->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users_master', 'email')->ignore($masterId),
            ],
            'language' => ['required', 'string', 'in:pt-BR,en-US,es-ES'],
            'theme' => ['required', 'string', 'in:light,dark'],
            'notifications' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => __('Informe o nome.'),
            'email.required' => __('Informe o e-mail.'),
            'email.email' => __('Informe um e-mail válido.'),
            'email.unique' => __('Este e-mail já está em uso.'),
            'language.in' => __('Idioma inválido.'),
            'theme.in' => __('Tema inválido.'),
        ];
    }
}