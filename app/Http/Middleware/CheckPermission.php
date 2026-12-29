<?php

namespace App\Http\Middleware;

use App\Models\Companies\CompanyUser;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * Uso: ->middleware('permission:laboratory_subscription_upgrade')
     *
     * Verifica se o CompanyUser do usuário autenticado (guard admin)
     * tem a permissão efetiva (regra 80 — integrada ao RBAC existente).
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = Auth::guard('admin')->user();

        if (! $user) {
            abort(401, __('Não autenticado.'));
        }

        $companyUser = CompanyUser::query()
            ->where('user_id', $user->id)
            ->first();

        if (! $companyUser) {
            abort(403, __('Usuário não vinculado a uma empresa.'));
        }

        if (! $companyUser->hasPermission($permission)) {
            abort(403, __('Você não tem permissão para esta ação.'));
        }

        // Compartilha o CompanyUser no request para os controllers
        $request->attributes->set('company_user', $companyUser);

        return $next($request);
    }
}