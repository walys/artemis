<?php

namespace App\Http\Middleware;

use App\Enums\Subscriptions\SubscriptionStatus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSubscriptionAccessible
{
    /**
     * Regra 16/22/62: a empresa com assinatura não acessível pode fazer login,
     * consultar informações básicas e regularizar a assinatura, mas não
     * utilizar os recursos contratados.
     *
     * Este middleware é aplicado APENAS nas rotas de recursos (exames,
     * pacientes, usuários, filiais, laboratórios, etc.), NÃO nas rotas
     * de assinatura/pagamento/perfil básico.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $company = $request->attributes->get('company');

        if ($company === null) {
            return $next($request);
        }

        $subscription = $company->subscriptions()
            ->whereIn('status', [
                SubscriptionStatus::Active,
                SubscriptionStatus::Trialing,
                SubscriptionStatus::PastDue,
            ])
            ->where(function ($query) {
                // status acessível e período vigente (ou teste/cortesia vigente)
                $query->where(function ($q) {
                    $q->whereNull('current_period_end')
                        ->orWhere('current_period_end', '>=', now());
                })
                ->orWhere(function ($q) {
                    $q->whereNotNull('trial_ends_at')
                        ->where('trial_ends_at', '>=', now());
                })
                ->orWhere(function ($q) {
                    $q->whereNotNull('courtesy_ends_at')
                        ->where('courtesy_ends_at', '>=', now());
                })
                ->orWhere(function ($q) {
                    $q->whereNotNull('courtesy_granted_by')
                        ->whereNull('courtesy_ends_at'); // cortesia indeterminada
                });
            })
            ->exists();

        if (! $subscription) {
            if ($request->header('X-Inertia')) {
                return redirect()->route('admin.subscription.expired');
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => __('Sua assinatura não está ativa. Regularize para continuar.'),
                    'code' => 'subscription_not_accessible',
                ], 403);
            }

            abort(403, __('Sua assinatura não está ativa.'));
        }

        return $next($request);
    }
}