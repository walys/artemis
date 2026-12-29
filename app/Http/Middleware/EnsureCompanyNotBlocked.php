<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCompanyNotBlocked
{
    /**
     * Regra 60–62: bloqueio administrativo prevalece sobre plano e permissões.
     * Login é permitido, mas operações funcionais são bloqueadas.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $company = $request->attributes->get('company');

        if ($company === null) {
            return $next($request);
        }

        if ($company->is_blocked) {
            // Para requisições Inertia, redireciona para a tela de bloqueio
            if ($request->header('X-Inertia')) {
                return redirect()->route('admin.blocked');
            }

            // Para API, 403 com mensagem
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => __('Sua empresa está bloqueada. Entre em contato com o suporte.'),
                    'code' => 'company_blocked',
                ], 403);
            }

            abort(403, __('Sua empresa está bloqueada.'));
        }

        return $next($request);
    }
}