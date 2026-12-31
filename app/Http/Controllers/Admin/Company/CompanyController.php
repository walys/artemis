<?php

namespace App\Http\Controllers\Admin\Company;

use App\Http\Controllers\Controller;
use App\Models\Settings\Country;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CompanyController extends Controller
{
    /**
     * Campos obrigatórios para o perfil da empresa ser considerado "completo".
     */
    public const REQUIRED_FIELDS = [
        'name',
        'cnpj',
        'country_id',
        'street',
        'number',
        'district',
        'city',
        'state',
        'cep',
        'phone',
    ];

    public function edit(Request $request): Response
    {
        $company = $request->attributes->get('company');
        $companyUser = $request->attributes->get('company_user');

        $countries = Country::query()
            ->orderBy('name')
            ->get(['id', 'name', 'code']);

        return Inertia::render('admin/company/Index', [
            'company' => [
                'id' => $company->id,
                'country_id' => $company->country_id,
                'name' => $company->name,
                'cnpj' => $company->cnpj,
                'website' => $company->website,
                'description' => $company->description,
                'street' => $company->street,
                'number' => $company->number,
                'district' => $company->district,
                'city' => $company->city,
                'state' => $company->state,
                'details' => $company->details,
                'cep' => $company->cep,
                'phone' => $company->phone,
                'profile_completed_at' => optional($company->profile_completed_at)->toIso8601String(),
            ],
            'countries' => $countries,
            'isOwner' => (bool) ($companyUser?->is_owner ?? false),
            'isProfileComplete' => $company->profile_completed_at !== null,
            'missingFields' => $this->missingFields($company),
        ]);
    }

    private function missingFields($company): array
    {
        $missing = [];

        foreach (self::REQUIRED_FIELDS as $field) {
            if (empty($company->{$field})) {
                $missing[] = $field;
            }
        }

        return $missing;
    }
}