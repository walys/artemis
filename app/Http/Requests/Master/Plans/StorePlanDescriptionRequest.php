<?php

namespace App\Http\Requests\Master\Plans;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePlanDescriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'plan_id' => ['required', 'integer', 'exists:plans,id'],

            'language_id' => [
                'required',
                'integer',
                'exists:languages,id',
                Rule::unique('plan_descriptions', 'language_id')
                    ->where(fn ($query) => $query->where('plan_id', $this->input('plan_id'))),
            ],

            'description' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'plan_id.required' => __('Selecione um plano.'),
            'plan_id.integer' => __('O plano selecionado é inválido.'),
            'plan_id.exists' => __('O plano selecionado não foi encontrado.'),

            'language_id.required' => __('Selecione um idioma.'),
            'language_id.integer' => __('O idioma selecionado é inválido.'),
            'language_id.exists' => __('O idioma selecionado não foi encontrado.'),
            'language_id.unique' => __('Este plano já possui uma descrição cadastrada para o idioma selecionado.'),

            'description.required' => __('Informe a descrição do plano.'),
            'description.string' => __('A descrição deve ser um texto válido.'),
        ];
    }
}