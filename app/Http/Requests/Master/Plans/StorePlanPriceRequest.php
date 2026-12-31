<?php

namespace App\Http\Requests\Master\Plans;

use App\Models\Plans\PlanPrice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePlanPriceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $fields = ['billing_interval', 'is_active'];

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
        return [
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
            'currency' => ['required', 'string', 'size:3'],
            'billing_interval' => ['required', 'string', Rule::in(['monthly', 'yearly'])],
            'amount' => ['required', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'plan_id.required' => __('Selecione um plano.'),
            'plan_id.integer' => __('O plano selecionado é inválido.'),
            'plan_id.exists' => __('O plano selecionado não foi encontrado.'),

            'currency.required' => __('Informe a moeda.'),
            'currency.string' => __('A moeda deve ser um texto válido.'),
            'currency.size' => __('A moeda deve possuir exatamente 3 caracteres.'),

            'billing_interval.required' => __('Selecione a periodicidade.'),
            'billing_interval.in' => __('A periodicidade selecionada é inválida.'),
            'billing_interval.string' => __('A periodicidade selecionada é inválida.'),

            'amount.required' => __('Informe o valor.'),
            'amount.integer' => __('O valor deve ser informado em centavos, sem casas decimais.'),
            'amount.min' => __('O valor não pode ser negativo.'),

            'is_active.required' => __('Informe o status do preço.'),
            'is_active.boolean' => __('O status informado é inválido.'),
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $exists = PlanPrice::query()
                    ->where('plan_id', $this->input('plan_id'))
                    ->where('currency', $this->input('currency'))
                    ->where('billing_interval', $this->input('billing_interval'))
                    ->exists();

                if ($exists) {
                    $validator->errors()->add(
                        'billing_interval',
                        __('Este plano já possui um preço cadastrado para essa moeda e periodicidade.')
                    );
                }
            },
        ];
    }
}