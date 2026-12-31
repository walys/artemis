<?php

namespace App\Services\Admin\Registration;

use App\Models\Settings\Country;
use App\Models\Companies\Company;
use App\Models\Companies\CompanyUser;
use App\Models\Companies\Filial;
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
        private RoleRegistrationService $roleRegistration,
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

        if (! $country) {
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

            $filial = $this->filialRegistration->create(
                $company,
                $country->id
            );

            $this->companyRegistration->attachOwner(
                $company,
                $user
            );

            // Cria as roles padrão da empresa (owner/admin/collaborator)
            $roles = $this->roleRegistration->create($company);

            // Pega o CompanyUser do owner (criado pelo attachOwner)
            $companyUser = CompanyUser::query()
                ->where('company_id', $company->id)
                ->where('user_id', $user->id)
                ->first();

            if ($companyUser) {
                // Atribui a role owner ao CompanyUser (company_user_roles)
                $companyUser->roles()->sync([$roles['owner']->id]);

                // Vincula o CompanyUser à filial matriz (company_user_branches)
                $filialMatriz = Filial::query()
                    ->where('company_id', $company->id)
                    ->where('is_headquarters', true)
                    ->first();

                if ($filialMatriz) {
                    $companyUser->filials()->sync([$filialMatriz->id]);
                }
            }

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