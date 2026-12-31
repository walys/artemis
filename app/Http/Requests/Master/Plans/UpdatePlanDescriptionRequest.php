<?php

namespace App\Http\Requests\Master\Plans;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePlanDescriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var \App\Models\Plans\PlanDescription $planDescription */
        $planDescription = $this->route('plan_description') ?? $this->route('planDescription');

        $planId = $this->input('plan_id', $planDescription?->plan_id);

        return [
            'plan_id' => ['sometimes', 'integer', 'exists:plans,id'],

            'language_id' => [
                'sometimes',
                'integer',
                'exists:languages,id',
                Rule::unique('plan_descriptions', 'language_id')
                    ->where(fn ($query) => $query->where('plan_id', $planId))
                    ->ignore($planDescription?->id),
            ],

            'description' => ['sometimes', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'plan_id.integer' => __('O plano selecionado é inválido.'),
            'plan_id.exists' => __('O plano selecionado não foi encontrado.'),

            'language_id.integer' => __('O idioma selecionado é inválido.'),
            'language_id.exists' => __('O idioma selecionado não foi encontrado.'),
            'language_id.unique' => __('Este plano já possui uma descrição cadastrada para o idioma selecionado.'),

            'description.string' => __('A descrição deve ser um texto válido.'),
        ];
    }
}