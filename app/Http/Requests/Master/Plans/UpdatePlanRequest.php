<?php

namespace App\Http\Requests\Master\Plans;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $isActive = $this->input('is_active');

        if (is_array($isActive) && array_key_exists('value', $isActive)) {
            $this->merge([
                'is_active' => $isActive['value'],
            ]);
        }
    }

    public function rules(): array
    {
        /** @var \App\Models\Plans\Plan $plan */
        $plan = $this->route('plan');

        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('plans', 'code')->ignore($plan?->id),
            ],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => __('Informe o nome do plano.'),
            'name.string' => __('O nome do plano deve ser um texto válido.'),
            'name.max' => __('O nome do plano não pode ter mais de 255 caracteres.'),

            'code.required' => __('Informe o código do plano.'),
            'code.string' => __('O código do plano deve ser um texto válido.'),
            'code.max' => __('O código do plano não pode ter mais de 50 caracteres.'),
            'code.unique' => __('Este código já está sendo utilizado por outro plano.'),

            'is_active.required' => __('Informe se o plano está ativo.'),
            'is_active.boolean' => __('O status do plano deve ser ativo ou inativo.'),
        ];
    }
}