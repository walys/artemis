<?php

namespace App\Http\Requests\Admin\Company;

use App\Models\Companies\Company;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCompanyRequest extends FormRequest
{
    /**
     * Só o owner da empresa pode editar os dados.
     * O middleware já resolveu company e company_user nos attributes.
     */
    public function authorize(): bool
    {
        $companyUser = $this->attributes->get('company_user');

        return (bool) ($companyUser?->is_owner ?? false);
    }

    public function failedAuthorization()
    {
        return response()->json([
            'message' => __('Apenas o proprietário pode editar os dados da empresa.'),
        ], 403);
    }

    /**
     * Normaliza o CNPJ antes de validar (só dígitos).
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('cnpj')) {
            $this->merge([
                'cnpj' => only_digits($this->input('cnpj')),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'cnpj' => ['nullable', 'string', 'size:14'],
            'country_id' => ['required', 'integer', 'exists:countries,id'],
            'website' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'street' => ['nullable', 'string', 'max:255'],
            'number' => ['nullable', 'string', 'max:50'],
            'district' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', 'string', 'max:50'],
            'details' => ['nullable', 'string'],
            'cep' => ['nullable', 'string', 'max:20'],
            'phone' => ['nullable', 'string', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => __('Informe o nome da empresa.'),
            'country_id.required' => __('Selecione o país.'),
            'country_id.exists' => __('País inválido.'),
            'cnpj.size' => __('CNPJ inválido. Informe 14 dígitos.'),
        ];
    }

    /**
     * Valida dígitos verificadores do CNPJ e unicidade (excluindo a própria empresa).
     */
    public function after(): array
    {
        return [
            function ($validator) {
                if (! $this->filled('cnpj')) {
                    return;
                }

                $cnpj = (string) $this->input('cnpj');

                if (! is_valid_cnpj($cnpj)) {
                    $validator->errors()->add('cnpj', __('CNPJ inválido.'));

                    return;
                }

                $company = $this->attributes->get('company');

                $exists = Company::query()
                    ->where('cnpj', $cnpj)
                    ->when($company, fn ($q) => $q->where('id', '!=', $company->id))
                    ->exists();

                if ($exists) {
                    $validator->errors()->add('cnpj', __('Este CNPJ já está cadastrado.'));
                }
            },
        ];
    }
}