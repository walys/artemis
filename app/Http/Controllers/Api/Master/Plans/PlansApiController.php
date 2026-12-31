<?php

namespace App\Http\Controllers\Api\Master\Plans;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\Plans\StorePlanRequest;
use App\Http\Requests\Master\Plans\UpdatePlanOrderRequest;
use App\Http\Requests\Master\Plans\UpdatePlanRequest;
use App\Models\Plans\Plan;
use App\Services\Plans\PlanService;
use Illuminate\Http\JsonResponse;

class PlansApiController extends Controller
{
    public function __construct(
        protected PlanService $planService
    ) {}

    /**
     * Lista todos os planos.
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'plans' => $this->planService->index(),
        ]);
    }

    /**
     * Cadastra um novo plano.
     */
    public function store(StorePlanRequest $request): JsonResponse
    {
        $plan = $this->planService->store($request->validated());

        return response()->json([
            'success' => true,
            'message' => __('Plano cadastrado com sucesso.'),
            'plan' => $plan,
        ], 201);
    }

    /**
     * Retorna um plano específico.
     */
    public function show(Plan $plan): JsonResponse
    {
        return response()->json([
            'plan' => $this->planService->show($plan),
        ]);
    }

    /**
     * Atualiza um plano existente.
     */
    public function update(UpdatePlanRequest $request, Plan $plan): JsonResponse
    {
        $updatedPlan = $this->planService->update($plan, $request->validated());

        return response()->json([
            'success' => true,
            'message' => __('Plano atualizado com sucesso.'),
            'plan' => $updatedPlan,
        ]);
    }

    /**
     * Exclui um plano.
     */
    public function destroy(Plan $plan): JsonResponse
    {
        $this->planService->destroy($plan);

        return response()->json([
            'success' => true,
            'message' => __('Plano excluído com sucesso.'),
        ]);
    }

    /**
     * Atualiza a ordem dos planos.
     */
    public function updateOrder(UpdatePlanOrderRequest $request): JsonResponse
    {
        $this->planService->updateOrder($request->validated()['plans']);

        return response()->json([
            'success' => true,
            'message' => __('Ordem dos planos atualizada com sucesso.'),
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