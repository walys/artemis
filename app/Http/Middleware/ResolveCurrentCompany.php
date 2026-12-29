<?php

namespace App\Http\Middleware;

use App\Models\Companies\Company;
use App\Models\Companies\CompanyUser;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ResolveCurrentCompany
{
    /**
     * Resolve a Company e o CompanyUser do usuário autenticado (guard admin)
     * e coloca no request attributes e no container.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('admin')->user();

        if (! $user) {
            return $next($request);
        }

        $companyUser = CompanyUser::query()
            ->where('user_id', $user->id)
            ->with('company')
            ->first();

        if (! $companyUser || ! $companyUser->company) {
            // Usuário sem company: deixa passar? Ou bloqueia?
            // Bloqueia com 403 para rotas que exigem company.
            abort(403, __('Usuário não vinculado a uma empresa.'));
        }

        $company = $companyUser->company;

        // Request attributes (para controllers)
        $request->attributes->set('company', $company);
        $request->attributes->set('company_user', $companyUser);

        // Container (para outros pontos do código)
        app()->instance('current_company', $company);
        app()->instance('current_company_user', $companyUser);

        return $next($request);
    }
}