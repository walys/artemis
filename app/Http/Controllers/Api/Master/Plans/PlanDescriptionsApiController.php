<?php

namespace App\Http\Controllers\Api\Master\Plans;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\Plans\StorePlanDescriptionRequest;
use App\Http\Requests\Master\Plans\UpdatePlanDescriptionRequest;
use App\Models\Plans\Plan;
use App\Models\Plans\PlanDescription;
use App\Services\Plans\PlanDescriptionService;
use Illuminate\Http\JsonResponse;

class PlanDescriptionsApiController extends Controller
{
    public function __construct(
        protected PlanDescriptionService $planDescriptionService
    ) {}

    /**
     * Lista os planos e suas descrições.
     */
    public function index(): JsonResponse
    {
        $descriptions = $this->planDescriptionService->index();

        return response()->json([
            'descriptions' => $descriptions,
        ]);
    }

    /**
     * Cadastra uma descrição.
     */
    public function store(StorePlanDescriptionRequest $request): JsonResponse
    {
        $description = $this->planDescriptionService->store($request->validated());

        return response()->json([
            'success' => true,
            'message' => __('Descrição cadastrada com sucesso.'),
            'description' => $description,
        ], 201);
    }

    /**
     * Exibe uma descrição.
     */
    public function show(PlanDescription $planDescription): JsonResponse
    {
        $description = $this->planDescriptionService->show($planDescription);

        return response()->json([
            'description' => $description,
        ]);
    }

    /**
     * Atualiza uma descrição.
     */
    public function update(UpdatePlanDescriptionRequest $request, PlanDescription $planDescription): JsonResponse
    {
        $description = $this->planDescriptionService->update($planDescription, $request->validated());

        return response()->json([
            'success' => true,
            'message' => __('Descrição atualizada com sucesso.'),
            'description' => $description,
        ]);
    }

    /**
     * Exclui uma descrição.
     */
    public function destroy(PlanDescription $planDescription): JsonResponse
    {
        $this->planDescriptionService->destroy($planDescription);

        return response()->json([
            'success' => true,
            'message' => __('Descrição excluída com sucesso.'),
        ]);
    }

    /**
     * Lista de planos para o Select (value/label).
     */
    public function planList(): JsonResponse
    {
        $plans = Plan::query()
            ->select('id as value', 'name as label')
            ->orderBy('sort_order')
            ->get()
            ->toArray();

        return response()->json(['plans' => $plans]);
    }
}