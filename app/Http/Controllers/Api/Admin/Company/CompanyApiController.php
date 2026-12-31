<?php

namespace App\Http\Controllers\Api\Admin\Company;

use App\Enums\Subscriptions\AuditOrigin;
use App\Http\Controllers\Admin\Company\CompanyController;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Company\UpdateCompanyRequest;
use App\Models\Companies\Company;
use App\Services\Address\CepService;
use App\Services\Admin\Registration\DocumentValidationService;
use App\Services\Audit\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class CompanyApiController extends Controller
{
    public function __construct(
        private AuditLogService $audit,
        private DocumentValidationService $documentValidation,
        private CepService $cep,
    ) {}

    /**
     * Atualiza o perfil da empresa (só o owner).
     */
    public function update(UpdateCompanyRequest $request): JsonResponse
    {
        $company = $request->attributes->get('company');
        $user = Auth::guard('admin')->user();
        $validated = $request->validated();

        $cnpj = $validated['cnpj'] ?? $company->cnpj;

        $previous = [
            'name' => $company->name,
            'cnpj' => $company->cnpj,
            'country_id' => $company->country_id,
            'street' => $company->street,
            'number' => $company->number,
            'district' => $company->district,
            'city' => $company->city,
            'state' => $company->state,
            'cep' => $company->cep,
            'phone' => $company->phone,
        ];

        $cnpjChanged = $company->cnpj !== $cnpj;

        $company->update([
            'name' => $validated['name'],
            'cnpj' => $cnpj,
            'country_id' => $validated['country_id'],
            'website' => $validated['website'] ?? null,
            'description' => $validated['description'] ?? null,
            'street' => $validated['street'] ?? null,
            'number' => $validated['number'] ?? null,
            'district' => $validated['district'] ?? null,
            'city' => $validated['city'] ?? null,
            'state' => $validated['state'] ?? null,
            'details' => $validated['details'] ?? null,
            'cep' => $validated['cep'] ?? null,
            'phone' => $validated['phone'] ?? null,
        ]);

        // Se o perfil ficou completo, seta profile_completed_at (se ainda não estava)
        $missing = $this->missingFields($company->fresh());
        if (empty($missing) && $company->profile_completed_at === null) {
            $company->update(['profile_completed_at' => now()]);

            $this->audit->log(
                event: 'company.profile_completed',
                origin: AuditOrigin::User,
                user: $user,
                companyId: $company->id,
                auditableType: Company::class,
                auditableId: $company->id,
                description: 'Perfil da empresa completado.',
            );
        }

        $this->audit->log(
            event: 'company.updated',
            origin: AuditOrigin::User,
            user: $user,
            companyId: $company->id,
            auditableType: Company::class,
            auditableId: $company->id,
            description: 'Perfil da empresa atualizado.',
            previousState: $previous,
            newState: [
                'name' => $company->name,
                'cnpj' => $company->cnpj,
                'country_id' => $company->country_id,
                'street' => $company->street,
                'number' => $company->number,
                'district' => $company->district,
                'city' => $company->city,
                'state' => $company->state,
                'cep' => $company->cep,
                'phone' => $company->phone,
            ],
        );

        if ($cnpjChanged) {
            $this->audit->log(
                event: 'company.cnpj_updated',
                origin: AuditOrigin::User,
                user: $user,
                companyId: $company->id,
                auditableType: Company::class,
                auditableId: $company->id,
                description: 'CNPJ da empresa alterado.',
                previousState: ['cnpj' => $previous['cnpj']],
                newState: ['cnpj' => $company->cnpj],
            );
        }

        return response()->json([
            'message' => __('Dados da empresa atualizados com sucesso.'),
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'cnpj' => $company->cnpj,
                'profile_completed_at' => optional($company->profile_completed_at)->toIso8601String(),
            ],
        ]);
    }

    /**
     * Consulta o CEP via ViaCEP.
     */
    public function lookupCep(string $cep): JsonResponse
    {
        try {
            $address = $this->cep->lookup($cep);

            return response()->json([
                'address' => $address,
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => $e->errors(),
            ], 422);
        }
    }

    private function missingFields(Company $company): array
    {
        $missing = [];

        foreach (CompanyController::REQUIRED_FIELDS as $field) {
            if (empty($company->{$field})) {
                $missing[] = $field;
            }
        }

        return $missing;
    }
}