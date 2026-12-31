<?php

namespace App\Http\Requests\Master\Plans;

use App\Models\Plans\PlanPrice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdatePlanPriceRequest extends FormRequest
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
            'plan_id' => ['sometimes', 'integer', 'exists:plans,id'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'billing_interval' => ['sometimes', 'string', Rule::in(['monthly', 'yearly'])],
            'amount' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'plan_id.integer' => __('O plano selecionado é inválido.'),
            'plan_id.exists' => __('O plano selecionado não foi encontrado.'),

            'currency.string' => __('A moeda deve ser um texto válido.'),
            'currency.size' => __('A moeda deve possuir exatamente 3 caracteres.'),

            'billing_interval.in' => __('A periodicidade selecionada é inválida.'),

            'amount.integer' => __('O valor deve ser informado em centavos, sem casas decimais.'),
            'amount.min' => __('O valor não pode ser negativo.'),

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

                /** @var PlanPrice $planPrice */
                $planPrice = $this->route('plan_price') ?? $this->route('planPrice');

                $planId = $this->input('plan_id', $planPrice?->plan_id);
                $currency = $this->input('currency', $planPrice?->currency);
                $billingInterval = $this->input('billing_interval', $planPrice?->billing_interval);

                $exists = PlanPrice::query()
                    ->where('plan_id', $planId)
                    ->where('currency', $currency)
                    ->where('billing_interval', $billingInterval)
                    ->where('id', '!=', $planPrice?->id)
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