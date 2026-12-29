<?php

namespace App\Http\Controllers\Api\Master\Companies;

use App\Http\Controllers\Controller;
use App\Models\Companies\Company;
use App\Models\Companies\CompanyStatusHistory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CompanyBlockApiController extends Controller
{
    /**
     * Bloqueia a empresa (regras 60–64).
     */
    public function block(Request $request, Company $company): JsonResponse
    {
        $master = Auth::guard('master')->user();

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3'],
        ]);

        if ($company->is_blocked) {
            return response()->json([
                'message' => __('A empresa já está bloqueada.'),
            ], 422);
        }

        $company->update(['is_blocked' => true]);

        CompanyStatusHistory::create([
            'company_id' => $company->id,
            'user_master_id' => $master->id,
            'action' => 'blocked',
            'reason' => $validated['reason'],
        ]);

        return response()->json([
            'message' => __('Empresa bloqueada com sucesso.'),
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'is_blocked' => (bool) $company->is_blocked,
            ],
        ]);
    }

    /**
     * Desbloqueia a empresa (regras 63–64).
     */
    public function unblock(Request $request, Company $company): JsonResponse
    {
        $master = Auth::guard('master')->user();

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3'],
        ]);

        if (! $company->is_blocked) {
            return response()->json([
                'message' => __('A empresa não está bloqueada.'),
            ], 422);
        }

        $company->update(['is_blocked' => false]);

        CompanyStatusHistory::create([
            'company_id' => $company->id,
            'user_master_id' => $master->id,
            'action' => 'unblocked',
            'reason' => $validated['reason'],
        ]);

        return response()->json([
            'message' => __('Empresa desbloqueada com sucesso.'),
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'is_blocked' => (bool) $company->is_blocked,
            ],
        ]);
    }
}