<?php

use Illuminate\Support\Facades\Route;

// Site
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\ExempleController;

// Master
use App\Http\Controllers\Master\Auth\LoginController as MasterLoginController;
use App\Http\Controllers\Master\Dashboard\DashboardController;
use App\Http\Controllers\Master\Settings\LanguageController;
use App\Http\Controllers\Master\Plans\PlanController;
use App\Http\Controllers\Master\Plans\PlanDescriptionsController;
use App\Http\Controllers\Master\Plans\PlanFeaturesController;
use App\Http\Controllers\Master\Plans\PlanPricesController;
use App\Http\Controllers\Master\Subscriptions\SubscriptionController as MasterSubscriptionController;
use App\Http\Controllers\Master\Profile\ProfileController as MasterProfileController;

// Admin
use App\Http\Controllers\Admin\Auth\RegisterController;
use App\Http\Controllers\Admin\Auth\LoginController as AdminLoginController;
use App\Http\Controllers\Admin\Dashboard\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\Blocked\BlockedController;
use App\Http\Controllers\Admin\Subscription\SubscriptionController;
use App\Http\Controllers\Admin\Profile\ProfileController;
use App\Http\Controllers\Admin\Company\CompanyController;

/*
|--------------------------------------------------------------------------
| Site
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'index'])
    ->name('home');

Route::get('/exemple', [ExempleController::class, 'index'])
    ->name('exemple');

/*
|--------------------------------------------------------------------------
| Master
|--------------------------------------------------------------------------
*/

Route::prefix('master')
    ->name('master.')
    ->group(function () {

        // Acesso público
        Route::get('/login', [MasterLoginController::class, 'index'])
            ->middleware('guest:master')
            ->name('login');

        // Área protegida
        Route::middleware('master.auth')->group(function () {

            Route::get('/dashboard', [DashboardController::class, 'index'])
                ->name('dashboard');

            // Perfil do Master
            Route::get('/profile', [MasterProfileController::class, 'edit'])
                ->name('profile.edit');

            // Idiomas
            Route::get('/languages', [LanguageController::class, 'index'])
                ->name('languages');

            // Planos
            Route::get('/plans', [PlanController::class, 'index'])
                ->name('plans');

            Route::get('/plans-description', [PlanDescriptionsController::class, 'index'])
                ->name('plans-description');

            Route::get('/plans-features', [PlanFeaturesController::class, 'index'])
                ->name('plans-feature');

            Route::get('/plans-prices', [PlanPricesController::class, 'index'])
                ->name('plans-prices');

            // Assinaturas (gestão pelo Master)
            Route::prefix('subscriptions')
                ->name('subscriptions.')
                ->group(function () {
                    Route::get('/', [MasterSubscriptionController::class, 'index'])
                        ->name('index');

                    Route::get('/{subscription}', [MasterSubscriptionController::class, 'show'])
                        ->name('show');

                    Route::get('/{subscription}/audit', [MasterSubscriptionController::class, 'audit'])
                        ->name('audit');
                });
        });
    });

/*
|--------------------------------------------------------------------------
| Admin
|--------------------------------------------------------------------------
*/

Route::prefix('admin')
    ->name('admin.')
    ->group(function () {

        // Cadastro público
        Route::get('/register', [RegisterController::class, 'index'])
            ->name('register');

        // Login público
        Route::get('/login', [AdminLoginController::class, 'index'])
            ->middleware('guest:admin')
            ->name('login');

        // Rotas protegidas
        Route::middleware('auth:admin')->group(function () {

            // Dashboard — informação básica (não exige assinatura acessível)
            Route::middleware(['company.current', 'company.not_blocked'])->group(function () {
                Route::get('/dashboard', [AdminDashboardController::class, 'index'])
                    ->name('dashboard');
            });

            // Perfil do Admin (usuário da empresa)
            Route::get('/profile', [ProfileController::class, 'edit'])
                ->name('profile.edit');

            // Perfil da Empresa (Company)
            Route::middleware(['company.current', 'company.not_blocked'])
                ->prefix('company')
                ->name('company.')
                ->group(function () {
                    Route::get('/', [CompanyController::class, 'edit'])
                        ->middleware('permission:laboratory_profile_view')
                        ->name('edit');
                });

            // Bloqueio (página acessível mesmo bloqueado — regra 62)
            Route::get('/blocked', [BlockedController::class, 'index'])
                ->middleware('company.current')
                ->name('blocked');

            // Assinatura expirada (página acessível mesmo com assinatura não acessível — regra 16/22)
            Route::get('/subscription/expired', [SubscriptionController::class, 'expired'])
                ->middleware('company.current')
                ->name('subscription.expired');

            // Assinatura — rotas que NÃO exigem assinatura acessível
            Route::middleware(['company.current', 'company.not_blocked'])
                ->prefix('subscription')
                ->name('subscription.')
                ->group(function () {
                    Route::get('/', [SubscriptionController::class, 'index'])
                        ->middleware('permission:laboratory_subscription_view')
                        ->name('index');

                    Route::get('/upgrade', [SubscriptionController::class, 'upgradeForm'])
                        ->middleware('permission:laboratory_subscription_upgrade')
                        ->name('upgrade');

                    Route::get('/downgrade', [SubscriptionController::class, 'downgradeForm'])
                        ->middleware('permission:laboratory_subscription_downgrade')
                        ->name('downgrade');
                });
        });
    });