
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

// Admin
use App\Http\Controllers\Api\Admin\Auth\RegisterApiController;
use App\Http\Controllers\Api\Admin\Auth\LoginApiController;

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
    });

/*
|--------------------------------------------------------------------------
| Usuário autenticado padrão
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});
