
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

// Admin
use App\Http\Controllers\Admin\Auth\RegisterController;
use App\Http\Controllers\Admin\Auth\LoginController as AdminLoginController;
use App\Http\Controllers\Admin\Dashboard\DashboardController as AdminDashboardController;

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

        // Dashboard e demais páginas protegidas serão adicionados aqui.
        // Rotas protegidas
        Route::middleware('auth:admin')->group(function () {

            Route::get('/dashboard', [AdminDashboardController::class, 'index'])
                ->name('dashboard');

        });
    });
