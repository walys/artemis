<?php

namespace App\Http\Requests\Master\Plans;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePlanFeatureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $fields = [
            'reports',
            'financial_management',
            'custom_branding',
            'data_export',
        ];

        foreach ($fields as $field) {
            $value = $this->input($field);

            if (is_array($value) && array_key_exists('value', $value)) {
                $this->merge([
                    $field => $value['value'],
                ]);
            }
        }
    }

    public function rules(): array
    {
        /** @var \App\Models\Plans\PlanFeature $planFeature */
        $planFeature = $this->route('plan_feature') ?? $this->route('planFeature');

        return [
            'plan_id' => [
                'sometimes',
                'integer',
                'exists:plans,id',
                Rule::unique('plan_features', 'plan_id')
                    ->ignore($planFeature?->id),
            ],

            'max_exams' => ['sometimes', 'integer', 'min:-1'],
            'max_laboratories' => ['sometimes', 'integer', 'min:-1'],
            'max_users' => ['sometimes', 'integer', 'min:-1'],
            'max_branches' => ['sometimes', 'integer', 'min:-1'],

            'reports' => ['sometimes', 'boolean'],
            'financial_management' => ['sometimes', 'boolean'],
            'custom_branding' => ['sometimes', 'boolean'],
            'data_export' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'plan_id.integer' => __('O plano selecionado é inválido.'),
            'plan_id.exists' => __('O plano selecionado não foi encontrado.'),
            'plan_id.unique' => __('Este plano já possui funcionalidades cadastradas.'),

            'max_exams.integer' => __('O limite de exames deve ser um número inteiro.'),
            'max_exams.min' => __('O limite de exames deve ser no mínimo -1.'),

            'max_laboratories.integer' => __('O limite de laboratórios deve ser um número inteiro.'),
            'max_laboratories.min' => __('O limite de laboratórios deve ser no mínimo -1.'),

            'max_users.integer' => __('O limite de usuários deve ser um número inteiro.'),
            'max_users.min' => __('O limite de usuários deve ser no mínimo -1.'),

            'max_branches.integer' => __('O limite de filiais deve ser um número inteiro.'),
            'max_branches.min' => __('O limite de filiais deve ser no mínimo -1.'),

            'reports.boolean' => __('A opção de relatórios deve ser verdadeira ou falsa.'),

            'financial_management.boolean' => __('A opção de gestão financeira deve ser verdadeira ou falsa.'),

            'custom_branding.boolean' => __('A opção de identidade visual deve ser verdadeira ou falsa.'),

            'data_export.boolean' => __('A opção de exportação de dados deve ser verdadeira ou falsa.'),
        ];
    }
}