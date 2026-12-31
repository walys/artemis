<?php

namespace App\Http\Controllers\Api\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Models\Plans\Plan;
use App\Models\Users\User;
use App\Models\Companies\Company;
use App\Services\Admin\Registration\DocumentValidationService;
use App\Services\Admin\Registration\RegisterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RegisterApiController extends Controller
{
    public function __construct(
        private DocumentValidationService $documentValidation,
        private RegisterService $registerService
    ) {}

    /**
     * Lista os planos e preços disponíveis para cadastro.
     */
    public function plans(): JsonResponse
    {
        $plans = Plan::query()
            ->where('is_active', true)
            ->whereHas('prices', function ($query) {
                $query->where('is_active', true);
            })
            ->with([
                'features',
                'prices' => function ($query) {
                    $query->where('is_active', true);
                },
                'descriptions.language:id,code',
            ])
            ->orderBy('sort_order')
            ->get();

        return response()->json([
            'plans' => $plans,
        ]);
    }

    /**
     * Valida a identificação informada.
     */
    public function validateIdentification(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'document_type' => ['required', 'in:cpf,cnpj'],
            'document' => ['required', 'string'],
        ]);

        $this->documentValidation->validateAndNormalize(
            $validated['document_type'],
            $validated['document']
        );

        return response()->json([
            'message' => 'Documento disponível para cadastro.',
            'available' => true,
        ]);
    }

    /**
     * Realiza o cadastro público de um laboratório.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'document_type' => ['required', 'in:cpf,cnpj'],
            'document' => ['required', 'string'],

            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email',
            ],

            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
            ],

            'plan_id' => [
                'required',
                'integer',
                'exists:plans,id',
            ],

            'plan_price_id' => [
                'required',
                'integer',
                'exists:plan_prices,id',
            ],
        ]);

        $this->registerService->register($validated);

        return response()->json([
            'message' => 'Cadastro realizado com sucesso.',
            'redirect_url' => '/admin/login',
        ], 201);
    }
}
