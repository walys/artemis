<?php

namespace App\Http\Controllers\Api\Master\Plans;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\Plans\StorePlanPriceRequest;
use App\Http\Requests\Master\Plans\UpdatePlanPriceRequest;
use App\Models\Plans\PlanPrice;
use App\Services\Plans\PlanPriceService;
use Illuminate\Http\JsonResponse;

class PlanPricesApiController extends Controller
{
    public function __construct(
        protected PlanPriceService $planPriceService
    ) {}

    /**
     * Lista os preços dos planos.
     */
    public function index(): JsonResponse
    {
        $prices = $this->planPriceService->index();

        return response()->json([
            'prices' => $prices,
        ]);
    }

    /**
     * Cadastra um preço.
     */
    public function store(StorePlanPriceRequest $request): JsonResponse
    {
        $price = $this->planPriceService->store($request->validated());

        return response()->json([
            'success' => true,
            'message' => __('Preço cadastrado com sucesso.'),
            'price' => $price,
        ], 201);
    }

    /**
     * Exibe um preço.
     */
    public function show(PlanPrice $planPrice): JsonResponse
    {
        $price = $this->planPriceService->show($planPrice);

        return response()->json([
            'price' => $price,
        ]);
    }

    /**
     * Atualiza um preço.
     */
    public function update(UpdatePlanPriceRequest $request, PlanPrice $planPrice): JsonResponse
    {
        $price = $this->planPriceService->update($planPrice, $request->validated());

        return response()->json([
            'success' => true,
            'message' => __('Preço atualizado com sucesso.'),
            'price' => $price,
        ]);
    }

    /**
     * Exclui um preço.
     */
    public function destroy(PlanPrice $planPrice): JsonResponse
    {
        $this->planPriceService->destroy($planPrice);

        return response()->json([
            'success' => true,
            'message' => __('Preço excluído com sucesso.'),
        ]);
    }
}