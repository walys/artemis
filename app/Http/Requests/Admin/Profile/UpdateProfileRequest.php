<?php

namespace App\Http\Requests\Admin\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    /**
     * Normaliza o CPF antes de validar (só dígitos).
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('cpf')) {
            $this->merge([
                'cpf' => only_digits($this->input('cpf')),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $userId = $this->user('admin')?->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'cpf' => ['nullable', 'string', 'size:11'],
            'language' => ['required', 'string', 'in:pt-BR,en-US,es-ES'],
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
            'cpf.size' => __('CPF inválido. Informe 11 dígitos.'),
            'language.in' => __('Idioma inválido.'),
        ];
    }

    /**
     * Valida os dígitos verificadores do CPF.
     */
    public function after(): array
    {
        return [
            function ($validator) {
                if (! $this->filled('cpf')) {
                    return;
                }

                if (! is_valid_cpf((string) $this->input('cpf'))) {
                    $validator->errors()->add('cpf', __('CPF inválido.'));
                }
            },
        ];
    }
}