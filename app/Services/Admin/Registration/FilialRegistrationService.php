<?php

namespace App\Services\Admin\Registration;

use App\Models\Companies\Company;
use App\Models\Companies\Filial;

class FilialRegistrationService
{
    public function __construct(
        private MockRegistrationDataService $mockData
    ) {}

    public function create(
        Company $company,
        int $countryId
    ): Filial {
        $data = $this->mockData->filial();

        return Filial::create([
            'company_id' => $company->id,
            'country_id' => $countryId,

            'name' => $data['name'],
            'cnpj' => null,

            'website' => $data['website'],
            'description' => $data['description'],

            'street' => $data['street'],
            'number' => $data['number'],
            'district' => $data['district'],
            'city' => $data['city'],
            'state' => $data['state'],
            'details' => $data['details'],
            'cep' => $data['cep'],
            'phone' => $data['phone'],

            'is_headquarters' => true,
        ]);
    }
}
