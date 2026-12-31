<?php

namespace App\Http\Requests\Master\Plans;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePlanOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'plans' => ['required', 'array', 'min:1'],
            'plans.*.id' => ['required', 'integer', 'exists:plans,id'],
            'plans.*.sort_order' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'plans.required' => __('Informe os planos para atualizar a ordem.'),
            'plans.array' => __('A lista de planos enviada é inválida.'),
            'plans.min' => __('Informe pelo menos um plano para atualizar.'),

            'plans.*.id.required' => __('O identificador do plano é obrigatório.'),
            'plans.*.id.integer' => __('O identificador do plano deve ser um número inteiro.'),
            'plans.*.id.exists' => __('Um dos planos informados não foi encontrado.'),

            'plans.*.sort_order.required' => __('A posição de cada plano é obrigatória.'),
            'plans.*.sort_order.integer' => __('A posição de cada plano deve ser um número inteiro.'),
            'plans.*.sort_order.min' => __('A posição de cada plano deve ser no mínimo 1.'),
        ];
    }
}