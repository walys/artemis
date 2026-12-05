<?php

namespace App\Services\Admin\Registration;

use App\Models\Settings\Country;
use App\Models\Companies\Company;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RegisterService
{
    public function __construct(
        private DocumentValidationService $documentValidation,
        private UserRegistrationService $userRegistration,
        private CompanyRegistrationService $companyRegistration,
        private FilialRegistrationService $filialRegistration,
        private SubscriptionRegistrationService $subscriptionRegistration,
    ) {}

    public function register(array $validated): Company
    {
        $documentType = $validated['document_type'];

        $document = $this->documentValidation->validateAndNormalize(
            $documentType,
            $validated['document']
        );

        $country = Country::query()
            ->where('code', 'BRA')
            ->first();

        if (!$country) {
            throw new RuntimeException(
                'Não foi possível identificar o país padrão do cadastro.'
            );
        }

        $registeredAt = now();

        return DB::transaction(function () use (
            $validated,
            $document,
            $documentType,
            $country,
            $registeredAt
        ) {
            $user = $this->userRegistration->create(
                $validated,
                $document,
                $documentType
            );

            $company = $this->companyRegistration->create(
                $country->id,
                $document,
                $documentType
            );

            $this->filialRegistration->create(
                $company,
                $country->id
            );

            $this->companyRegistration->attachOwner(
                $company,
                $user
            );

            $this->subscriptionRegistration->create(
                $company,
                (int) $validated['plan_id'],
                (int) $validated['plan_price_id'],
                $registeredAt
            );

            return $company;
        });
    }
}
