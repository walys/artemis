<?php

namespace App\Services\Admin\Registration;

use App\Models\Companies\Company;
use App\Models\Users\User;
use App\Services\Admin\Integrations\Cnpja\CnpjConsultationService;

class CompanyRegistrationService
{
    public function __construct(
        private MockRegistrationDataService $mockData,
        private CnpjConsultationService $cnpjConsultation
    ) {}

    public function create(
        int $countryId,
        string $document,
        string $documentType
    ): Company {
        $mockCompany = $this->mockData->company();

        $cnpjData = $documentType === 'cnpj'
            ? $this->cnpjConsultation->consult($document)
            : null;

        $address = is_array($cnpjData['address'] ?? null)
            ? $cnpjData['address']
            : [];

        $phones = is_array($cnpjData['phones'] ?? null)
            ? $cnpjData['phones']
            : [];

        $firstPhone = $phones[0] ?? null;

        $phone = is_array($firstPhone)
            ? trim(
                ($firstPhone['area'] ?? '') . ' ' .
                ($firstPhone['number'] ?? '')
            )
            : null;

        return Company::create([
            'country_id' => $countryId,
            'name' => $cnpjData['company']['name']
                ?? $mockCompany['name'],
            'cnpj' => $documentType === 'cnpj'
                ? $document
                : null,

            'website' => $mockCompany['website'],
            'description' => $mockCompany['description'],

            'street' => $address['street']
                ?? $mockCompany['street'],
            'number' => $address['number']
                ?? $mockCompany['number'],
            'district' => $address['district']
                ?? $mockCompany['district'],
            'city' => $address['city']
                ?? $mockCompany['city'],
            'state' => $address['state']
                ?? $mockCompany['state'],
            'details' => $address['details']
                ?? $mockCompany['details'],
            'cep' => $address['zip']
                ?? $mockCompany['cep'],
            'phone' => $phone ?: $mockCompany['phone'],

            'profile_completed_at' => null,
            'is_blocked' => false,
        ]);
    }

    public function attachOwner(Company $company, User $user): void
    {
        $company->users()->attach($user->id, [
            'is_owner' => true,
        ]);
    }
}
