<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Site
use App\Http\Controllers\Site\LanguageController;

// Master
use App\Http\Controllers\Api\Master\Auth\LoginController as MasterLoginController;
use App\Http\Controllers\Api\Master\Settings\LanguageApiController;
use App\Http\Controllers\Api\Master\Plans\PlansApiController;
use App\Http\Controllers\Api\Master\Plans\PlanDescriptionsApiController;
use App\Http\Controllers\Api\Master\Plans\PlanFeaturesApiController;
use App\Http\Controllers\Api\Master\Plans\PlanPricesApiController;
use App\Http\Controllers\Api\Master\Subscriptions\SubscriptionApiController as MasterSubscriptionApiController;
use App\Http\Controllers\Api\Master\Companies\CompanyBlockApiController;
use App\Http\Controllers\Api\Master\Profile\ProfileApiController as MasterProfileApiController;

// Admin
use App\Http\Controllers\Api\Admin\Auth\RegisterApiController;
use App\Http\Controllers\Api\Admin\Auth\LoginApiController;
use App\Http\Controllers\Api\Admin\Subscription\SubscriptionApiController;
use App\Http\Controllers\Api\Admin\Company\CompanyApiController;
use App\Http\Controllers\Api\Admin\Profile\ProfileApiController;

/*
|--------------------------------------------------------------------------
| Rotas públicas do site
|--------------------------------------------------------------------------
*/

Route::get('/site/languages', [LanguageController::class, 'index']);

/*
|--------------------------------------------------------------------------
| Master
|--------------------------------------------------------------------------
*/

Route::prefix('master')->group(function () {

    // Autenticação pública
    Route::post('/login', [MasterLoginController::class, 'store'])
        ->middleware('guest:master');

    // Rotas protegidas
    Route::middleware('master.auth')->group(function () {

        Route::post('/logout', [MasterLoginController::class, 'destroy']);
        Route::get('/me', [MasterLoginController::class, 'me']);

        // Perfil do Master (API — JSON)
        Route::prefix('profile')
            ->name('master.profile.api.')
            ->group(function () {
                Route::put('/', [MasterProfileApiController::class, 'update'])
                    ->name('update');

                Route::put('/password', [MasterProfileApiController::class, 'updatePassword'])
                    ->name('password');
            });

        // Idiomas
        Route::get('/settings/languages', [LanguageApiController::class, 'index'])
            ->name('master.settings.languages.index');

        Route::post('/settings/languages/portuguese', [LanguageApiController::class, 'savePortuguese'])
            ->name('master.settings.languages.post');

        Route::get('/settings/get-languages', [LanguageApiController::class, 'getLanguages'])
            ->name('master.settings.languages-list');

        // Lista específica de planos: antes do apiResource
        Route::get('/plans/plan-list', [PlansApiController::class, 'planList'])
            ->name('master.plans.plan-list');

        Route::post('/plans/update-order', [PlansApiController::class, 'updateOrder'])
            ->name('master.plans.update-order');

        // Planos
        Route::apiResource('plans', PlansApiController::class)
            ->names('master.plans');

        // Descrições dos planos
        Route::apiResource('plan-description', PlanDescriptionsApiController::class)
            ->names('master.plans.description');

        // Recursos dos planos
        Route::apiResource('plan-feature', PlanFeaturesApiController::class)
            ->names('master.plans.feature');

        // Preços dos planos
        Route::apiResource('plan-price', PlanPricesApiController::class)
            ->names('master.plans.price');

        // Assinaturas (gestão pelo Master)
        Route::prefix('subscriptions')->group(function () {

            Route::get('/', [MasterSubscriptionApiController::class, 'index'])
                ->name('master.subscriptions.api.index');

            Route::get('/{subscription}', [MasterSubscriptionApiController::class, 'show'])
                ->name('master.subscriptions.api.show');

            Route::post('/{subscription}/customize', [MasterSubscriptionApiController::class, 'customize'])
                ->name('master.subscriptions.customize');

            Route::post('/{subscription}/courtesy', [MasterSubscriptionApiController::class, 'grantCourtesy'])
                ->name('master.subscriptions.courtesy.grant');

            Route::post('/{subscription}/courtesy/extend', [MasterSubscriptionApiController::class, 'extendCourtesy'])
                ->name('master.subscriptions.courtesy.extend');

            Route::post('/{subscription}/courtesy/revoke', [MasterSubscriptionApiController::class, 'revokeCourtesy'])
                ->name('master.subscriptions.courtesy.revoke');

            Route::post('/{subscription}/suspend', [MasterSubscriptionApiController::class, 'suspend'])
                ->name('master.subscriptions.suspend');

            Route::post('/{subscription}/unsuspend', [MasterSubscriptionApiController::class, 'unsuspend'])
                ->name('master.subscriptions.unsuspend');

            Route::post('/{subscription}/payments/{payment}/confirm', [MasterSubscriptionApiController::class, 'confirmPayment'])
                ->name('master.subscriptions.payments.confirm');

            Route::post('/{subscription}/swap', [MasterSubscriptionApiController::class, 'swap'])
                ->name('master.subscriptions.swap');
        });

        // Bloqueio de empresa (Master)
        Route::prefix('companies')->group(function () {

            Route::post('/{company}/block', [CompanyBlockApiController::class, 'block'])
                ->name('master.companies.block');

            Route::post('/{company}/unblock', [CompanyBlockApiController::class, 'unblock'])
                ->name('master.companies.unblock');
        });
    });
});

/*
|--------------------------------------------------------------------------
| Admin - rotas públicas
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->group(function () {

    // Validar identificação no cadastro
    Route::post('/register/validate-identification', [
        RegisterApiController::class,
        'validateIdentification',
    ])->name('admin.register.validate-identification');

    // Cadastro
    Route::post('/register', [RegisterApiController::class, 'store'])
        ->name('admin.register');

    // Planos disponíveis
    Route::get('/plans', [RegisterApiController::class, 'plans'])
        ->name('admin.plans');

    // Login
    Route::post('/login', [LoginApiController::class, 'store'])
        ->middleware('guest:admin')
        ->name('admin.login');
});

/*
|--------------------------------------------------------------------------
| Admin - rotas protegidas
|--------------------------------------------------------------------------
*/

Route::prefix('admin')
    ->middleware('auth:admin')
    ->group(function () {

        Route::get('/me', [LoginApiController::class, 'me'])
            ->name('admin.me');

        Route::post('/logout', [LoginApiController::class, 'destroy'])
            ->name('admin.logout');

        // Admin — Perfil da Empresa
        Route::prefix('company')
            ->name('company.')
            ->middleware(['company.current', 'company.not_blocked'])
            ->group(function () {
                Route::put('/', [CompanyApiController::class, 'update'])
                    ->middleware('permission:laboratory_profile_update')
                    ->name('admin.update');

                Route::get('/cep/{cep}', [CompanyApiController::class, 'lookupCep'])
                    ->name('admin.cep');
            });

        Route::prefix('profile')
            ->name('profile.api.')
            ->group(function () {
                Route::put('/', [ProfileApiController::class, 'update'])
                    ->name('update');

                Route::put('/password', [ProfileApiController::class, 'updatePassword'])
                    ->name('password');
            });

        // Assinatura — ações da empresa
        Route::prefix('subscription')
            ->name('subscription.')
            ->middleware(['company.current', 'company.not_blocked'])
            ->group(function () {
                Route::post('/upgrade', [SubscriptionApiController::class, 'upgrade'])
                    ->middleware('permission:laboratory_subscription_upgrade')
                    ->name('upgrade');

                Route::post('/downgrade', [SubscriptionApiController::class, 'downgrade'])
                    ->middleware('permission:laboratory_subscription_downgrade')
                    ->name('downgrade');

                Route::post('/cancel-scheduled-downgrade', [SubscriptionApiController::class, 'cancelScheduledDowngrade'])
                    ->middleware('permission:laboratory_subscription_downgrade')
                    ->name('cancel-scheduled-downgrade');

                Route::post('/cancel', [SubscriptionApiController::class, 'cancel'])
                    ->middleware('permission:laboratory_subscription_cancel')
                    ->name('cancel');

                Route::post('/reactivate', [SubscriptionApiController::class, 'reactivate'])
                    ->middleware('permission:laboratory_subscription_reactivate')
                    ->name('reactivate');

                Route::get('/payments', [SubscriptionApiController::class, 'payments'])
                    ->middleware('permission:laboratory_subscription_payment_history')
                    ->name('payments');
            });
    });

/*
|--------------------------------------------------------------------------
| Usuário autenticado padrão
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});