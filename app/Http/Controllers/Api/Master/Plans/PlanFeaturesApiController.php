<?php

namespace App\Http\Controllers\Api\Master\Plans;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\Plans\StorePlanFeatureRequest;
use App\Http\Requests\Master\Plans\UpdatePlanFeatureRequest;
use App\Models\Plans\PlanFeature;
use App\Services\Plans\PlanFeatureService;
use Illuminate\Http\JsonResponse;

class PlanFeaturesApiController extends Controller
{
    public function __construct(
        protected PlanFeatureService $planFeatureService
    ) {}

    /**
     * Lista os planos e suas funcionalidades.
     */
    public function index(): JsonResponse
    {
        $features = $this->planFeatureService->index();

        return response()->json([
            'features' => $features,
        ]);
    }

    /**
     * Cadastra as funcionalidades de um plano.
     */
    public function store(StorePlanFeatureRequest $request): JsonResponse
    {
        $feature = $this->planFeatureService->store($request->validated());

        return response()->json([
            'message' => __('Funcionalidades cadastradas com sucesso.'),
            'feature' => $feature,
        ], 201);
    }

    /**
     * Exibe as funcionalidades de um plano.
     */
    public function show(PlanFeature $planFeature): JsonResponse
    {
        $feature = $this->planFeatureService->show($planFeature);

        return response()->json([
            'feature' => $feature,
        ]);
    }

    /**
     * Atualiza as funcionalidades de um plano.
     */
    public function update(UpdatePlanFeatureRequest $request, PlanFeature $planFeature): JsonResponse
    {
        $feature = $this->planFeatureService->update(
            $planFeature,
            $request->validated()
        );

        return response()->json([
            'message' => __('Funcionalidades atualizadas com sucesso.'),
            'feature' => $feature,
        ]);
    }

    /**
     * Exclui as funcionalidades de um plano.
     */
    public function destroy(PlanFeature $planFeature): JsonResponse
    {
        $this->planFeatureService->destroy($planFeature);

        return response()->json([
            'message' => __('Funcionalidades excluídas com sucesso.'),
        ]);
    }
}